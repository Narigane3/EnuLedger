<?php

namespace App\Actions\Economy;

use App\Actions\Production\ComputePlanCost;
use App\Domain\Economy\EconomySettings;
use App\Domain\Economy\ProfitabilityCalculator;
use App\Domain\Economy\ProfitabilityThresholds;
use App\Domain\Economy\SettingsRepository;
use App\Domain\Economy\Verdict;
use App\Domain\Production\ArrayRecipeLookup;
use App\Domain\Production\LineInput;
use App\Domain\Production\PlanInput;
use App\Domain\Production\PriceBookSource;
use App\Domain\Production\ProductionCostCalculator;
use App\Domain\Production\ProfessionResolver;
use App\Domain\Production\RecipeCatalog;
use App\Domain\Trading\ItemKey;
use App\Domain\Trading\OrderFigures;
use App\Domain\Trading\TradeMetrics;
use App\Domain\Trading\TradingRepository;
use App\Models\CatalogItem;
use App\Models\MarketOrder;
use App\Models\PriceObservation;
use App\Models\Server;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Rankings of the most profitable recipes and of the best-selling items (CDC §5.13). Indicative: everything relies on
 * prices the player typed. A recipe is ranked only when its product has a sale price observation on the server AND every
 * ingredient has a price; the others are counted, never ranked with a made-up cost.
 */
class GetEconomyRankings
{
    private const MAX_RECIPES = 50;

    private const MAX_ORDERS = 100;

    public function __construct(
        private readonly TradingRepository $trading,
        private readonly RecipeCatalog $recipes,
        private readonly PriceBookSource $prices,
        private readonly ProductionCostCalculator $costCalculator,
        private readonly ProfitabilityCalculator $profitability,
        private readonly ProfessionResolver $professions,
        private readonly SettingsRepository $settings,
    ) {}

    /**
     * @return array{server: Server|null, recipes: array<int, array<string, mixed>>, incompleteCount: int, orders: array<int, array<string, mixed>>}
     */
    public function handle(User $user, ?int $serverId, ?string $profession, int $days): array
    {
        $server = $this->resolveServer($user, $serverId);

        if ($server === null) {
            return ['server' => null, 'recipes' => [], 'incompleteCount' => 0, 'orders' => []];
        }

        $economy = $this->settings->economySettings($user->id);
        $since = now()->subDays($days);

        [$recipes, $incomplete] = $this->recipeRanking($user, $server, $profession, $since, $economy);

        return [
            'server' => $server,
            'recipes' => $recipes,
            'incompleteCount' => $incomplete,
            'orders' => $this->orderRanking($user, $server, $since, $economy->thresholds),
        ];
    }

    private function resolveServer(User $user, ?int $serverId): ?Server
    {
        $servers = $this->trading->servers();

        if ($serverId !== null && ($found = $servers->firstWhere('id', $serverId))) {
            return $found;
        }

        $id = $this->trading->latestServerId($user->id) ?? $this->trading->characters($user->id)->first()?->server_id;

        return $servers->firstWhere('id', $id) ?? $servers->first();
    }

    /**
     * @return array{0: list<array<string, mixed>>, 1: int}
     */
    private function recipeRanking(User $user, Server $server, ?string $profession, \DateTimeInterface $since, EconomySettings $economy): array
    {
        // The item key ("c:123") is the reliable link to the catalogue, whatever the observation row says.
        $latest = $this->trading->latestObservations($user->id, $server->id)
            ->filter(fn (PriceObservation $o, string $key) => ItemKey::catalogItemId($key) !== null && $o->observed_at >= $since);

        $products = $this->recipes->itemsWithRecipe(array_values($latest->keys()->map(fn (string $key) => (int) ItemKey::catalogItemId($key))->unique()->all()))
            ->filter(fn (CatalogItem $item) => $profession === null || $this->inProfession($item, $profession))
            ->values();

        if ($products->isEmpty()) {
            return [[], 0];
        }

        $refs = [];
        foreach ($products as $product) {
            foreach ($product->recipe ?? [] as $row) {
                $refs[] = $row;
            }
        }
        $ingredients = $this->recipes->ingredients($refs);

        $inputs = [];
        $keys = [];
        foreach ($products as $product) {
            $lines = [];
            foreach ($product->recipe ?? [] as $index => $row) {
                $ingredient = $ingredients[$row['item_subtype'].':'.$row['item_ankama_id']] ?? null;
                $key = ComputePlanCost::ingredientKey($ingredient?->id, (string) $row['item_subtype'], (int) $row['item_ankama_id']);
                $keys[] = $key;
                $lines[] = new LineInput($index + 1, $key, $ingredient !== null ? $ingredient->name : 'Ingrédient #'.$row['item_ankama_id'], (int) $row['quantity']);
            }
            $inputs[$product->id] = $lines;
        }

        $book = $this->prices->forKeys($user->id, $server->id, array_values(array_unique($keys)));
        $noRecipes = new ArrayRecipeLookup([]);

        $ranked = [];
        $incomplete = 0;
        foreach ($products as $product) {
            $cost = $this->costCalculator->calculate(new PlanInput(1, 0, 0, false, $inputs[$product->id]), $book, $noRecipes);

            if ($cost->incomplete || $inputs[$product->id] === []) {
                $incomplete++;

                continue;
            }

            $observation = $latest->get(ItemKey::for($product->id, ''));
            $price = $observation?->unit_price;
            if ($price === null) {
                continue;
            }

            $result = $this->profitability->calculate($cost->unitCost, $price, $economy->taxRate, $economy->thresholds);
            $age = (int) floor(now()->diffInSeconds($observation->observed_at, true) / 86400);

            $ranked[] = [
                'catalogItemId' => $product->id,
                'name' => $product->name,
                'profession' => $this->professions->forType($product->type?->name)['name'],
                'unitCost' => $cost->unitCost,
                'expectedUnitPrice' => $price,
                'marginPerUnit' => $result->marginPerUnit,
                'marginPercent' => $result->marginPercent,
                'verdict' => $result->verdict->value,
                'priceAgeDays' => $age,
                'stale' => $age > $economy->staleDays,
            ];
        }

        usort($ranked, fn (array $a, array $b) => ($b['marginPercent'] ?? -INF) <=> ($a['marginPercent'] ?? -INF));

        return [array_slice($ranked, 0, self::MAX_RECIPES), $incomplete];
    }

    private function inProfession(CatalogItem $item, string $profession): bool
    {
        return $this->professions->forType($item->type?->name)['key'] === $profession;
    }

    /**
     * Closed orders of the period grouped by item.
     *
     * @return array<int, array<string, mixed>>
     */
    private function orderRanking(User $user, Server $server, \DateTimeInterface $since, ProfitabilityThresholds $thresholds): array
    {
        $closed = $this->trading->ordersForServer($user->id, $server->id)
            ->filter(fn (MarketOrder $o) => $o->status !== MarketOrder::LISTED && $o->resolved_at !== null && $o->resolved_at >= $since);

        /** @var Collection<string, Collection<int, MarketOrder>> $groups */
        $groups = $closed->groupBy('item_key');

        $rows = $groups->map(function (Collection $orders, string $key) use ($thresholds) {
            $net = 0;
            $costBasis = 0;
            $units = 0;
            $daysTotal = 0;
            $soldCount = 0;

            foreach ($orders as $order) {
                $metrics = new TradeMetrics(new OrderFigures($order->lots, $order->lot_size, $order->lot_price, $order->unit_cost, $order->tax_paid, $order->listed_at, $order->resolved_at));

                if ($order->status === MarketOrder::SOLD) {
                    $net += $metrics->net();
                    $costBasis += $metrics->costBasis();
                    $units += $metrics->units();
                    $daysTotal += $metrics->days();
                    $soldCount++;
                } else {
                    $net -= $order->tax_paid;
                }
            }

            $percent = $costBasis === 0 ? null : round($net / $costBasis * 100, 2);
            $first = $orders->first();

            return [
                'itemKey' => $key,
                'itemName' => $first->item_name,
                'catalogItemId' => $first->catalog_item_id,
                'ordersCount' => $orders->count(),
                'units' => $units,
                'net' => $net,
                'marginPercent' => $percent,
                'avgDaysToSell' => $soldCount === 0 ? null : round($daysTotal / $soldCount, 1),
                'verdict' => ($soldCount === 0 ? Verdict::Loss : $thresholds->verdictFor($percent, $net))->value,
            ];
        })->sortByDesc('net')->values();

        return $rows->take(self::MAX_ORDERS)->all();
    }
}
