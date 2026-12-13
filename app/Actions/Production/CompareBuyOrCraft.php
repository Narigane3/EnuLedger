<?php

namespace App\Actions\Production;

use App\Domain\Production\ArrayRecipeLookup;
use App\Domain\Production\BuyOrCraft;
use App\Domain\Production\LineInput;
use App\Domain\Production\PlanInput;
use App\Domain\Production\PriceBookSource;
use App\Domain\Production\PriceSource;
use App\Domain\Production\ProductionCostCalculator;
use App\Domain\Production\ProductionRepository;
use App\Domain\Production\RecipeCatalog;
use App\Domain\Production\SupplyMode;
use App\Domain\Trading\ItemKey;
use App\Models\CatalogItem;
use App\Models\User;
use Carbon\CarbonInterface;

class CompareBuyOrCraft
{
    public function __construct(
        private readonly RecipeCatalog $recipes,
        private readonly PriceBookSource $prices,
        private readonly ProductionCostCalculator $calculator,
        private readonly ProductionRepository $plans,
    ) {}

    /**
     * Crafting cost of ONE unit (every ingredient bought at its latest price, no annex cost) against the price
     * of buying it, on one server (CDC F12.8).
     *
     * @return array{craft: array{unitCost: int|null, incomplete: bool, missingCount: int}|null, buy: array{lastUnitPrice: int|null, avgUnitPrice: int|null, observedAt: CarbonInterface|null}, verdict: string, savings: int|null, planId: int|null}
     */
    public function handle(User $user, CatalogItem $item, int $serverId): array
    {
        $key = ItemKey::for($item->id, $item->name);
        $recipe = $item->category === 'equipment' ? ($item->recipe ?: null) : null;
        $craft = null;
        $lines = [];

        $ingredients = $recipe ? $this->recipes->ingredients($recipe) : [];
        $keys = [$key];

        foreach ($recipe ?? [] as $i => $row) {
            $ingredient = $ingredients[$row['item_subtype'].':'.$row['item_ankama_id']] ?? null;
            $ingredientKey = ComputePlanCost::ingredientKey($ingredient?->id, (string) $row['item_subtype'], (int) $row['item_ankama_id']);
            $keys[] = $ingredientKey;
            $lines[] = new LineInput($i + 1, $ingredientKey, $ingredient !== null ? $ingredient->name : 'Ingrédient #'.$row['item_ankama_id'], (int) $row['quantity'], PriceSource::Last, SupplyMode::Buy);
        }

        $book = $this->prices->forKeys($user->id, $serverId, $keys);

        if ($recipe) {
            $cost = $this->calculator->calculate(new PlanInput(1, 0, 0, false, $lines), $book, new ArrayRecipeLookup);
            $craft = ['unitCost' => $cost->incomplete ? null : $cost->unitCost, 'incomplete' => $cost->incomplete, 'missingCount' => $cost->missingCount];
        }

        $quote = $book->quote($key);
        $buyPrice = $quote->last ?? $quote->avg;
        $verdict = BuyOrCraft::decide($craft['unitCost'] ?? null, $craft['incomplete'] ?? true, $buyPrice);

        return [
            'craft' => $craft,
            'buy' => [
                'lastUnitPrice' => $quote->last,
                'avgUnitPrice' => $quote->avg,
                'observedAt' => $this->prices->lastObservedAt($user->id, $serverId, $key),
            ],
            'verdict' => $verdict['verdict'],
            'savings' => $verdict['savings'],
            'planId' => $this->plans->plannedPlanId($user->id, $serverId, $item->id),
        ];
    }
}
