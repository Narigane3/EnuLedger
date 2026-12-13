<?php

namespace App\Actions\Trading;

use App\Domain\Economy\ProfitabilityThresholds;
use App\Domain\Economy\SettingsRepository;
use App\Domain\Trading\OrderFigures;
use App\Domain\Trading\StockBook;
use App\Domain\Trading\StockEntry;
use App\Domain\Trading\TradeMetrics;
use App\Domain\Trading\TradingRepository;
use App\Models\Character;
use App\Models\MarketOrder;
use App\Models\Server;
use App\Models\StockLot;
use App\Models\User;
use Illuminate\Support\Collection;

class GetTradingOverview
{
    public function __construct(
        private readonly TradingRepository $trading,
        private readonly SettingsRepository $settings,
    ) {}

    /**
     * Everything the trading page shows for one server: stock, listed orders, closed orders, totals.
     * The server defaults to the one of the user's latest trading activity, then of their first character,
     * then the first server.
     *
     * @return array<string, mixed> catalogItemId is given for every row, the HTTP layer adds the image URLs
     */
    public function handle(User $user, ?int $serverId = null): array
    {
        $servers = $this->trading->servers();
        $characters = $this->trading->characters($user->id);
        $server = $this->resolveServer($user, $serverId, $servers, $characters);

        if ($server === null) {
            return $this->empty($servers, $characters, $user);
        }

        $lots = $this->trading->lotsForServer($user->id, $server->id);
        $orders = $this->trading->ordersForServer($user->id, $server->id);
        $lastPrices = $this->trading->latestObservations($user->id, $server->id);

        $stock = $lots->groupBy('item_key')->map(function (Collection $group, string $key) use ($lastPrices) {
            $book = new StockBook($group->map(fn (StockLot $l) => new StockEntry($l->id, $l->quantity_remaining, $l->unit_cost))->all());
            $first = $group->first();

            return [
                'itemKey' => $key,
                'itemName' => $first->item_name,
                'catalogItemId' => $first->catalog_item_id,
                'quantity' => $book->quantity(),
                'avgCost' => $book->averageUnitCost(),
                'value' => $book->value(),
                'lastUnitPrice' => $lastPrices->get($key)?->unit_price,
            ];
        })->sortBy('itemName', SORT_NATURAL | SORT_FLAG_CASE)->values();

        $listed = $orders->where('status', MarketOrder::LISTED)->sortBy('listed_at')->values();
        $closed = $orders->whereIn('status', [MarketOrder::SOLD, MarketOrder::WITHDRAWN])->sortByDesc('resolved_at')->values();
        $sold = $orders->where('status', MarketOrder::SOLD);
        $thresholds = $this->settings->economySettings($user->id)->thresholds;

        return [
            'server' => ['id' => $server->id, 'name' => $server->name],
            'servers' => $this->serverList($servers),
            'stock' => $stock->all(),
            'orders' => $listed->map(fn (MarketOrder $o) => $this->listedRow($o))->all(),
            'history' => $closed->take(30)->map(fn (MarketOrder $o) => $this->closedRow($o, $thresholds))->all(),
            'summary' => [
                'realizedNet' => $sold->sum(fn (MarketOrder $o) => $this->metrics($o)->net()),
                'taxesPaid' => $orders->sum('tax_paid'),
                'stockValue' => $stock->sum('value'),
                'theoreticalNet' => $listed->sum(fn (MarketOrder $o) => $this->metrics($o)->net()),
                'soldCount' => $sold->count(),
            ],
            'characters' => $this->characterList($characters),
            'taxRate' => $this->settings->hdvTaxRate($user->id),
        ];
    }

    /**
     * @param  Collection<int, Server>  $servers
     * @param  Collection<int, Character>  $characters
     */
    private function resolveServer(User $user, ?int $serverId, Collection $servers, Collection $characters): ?Server
    {
        if ($serverId !== null && ($found = $servers->firstWhere('id', $serverId))) {
            return $found;
        }

        $id = $this->trading->latestServerId($user->id) ?? $characters->first()?->server_id;

        return $servers->firstWhere('id', $id) ?? $servers->first();
    }

    /**
     * @param  Collection<int, Server>  $servers
     * @param  Collection<int, Character>  $characters
     * @return array<string, mixed>
     */
    private function empty(Collection $servers, Collection $characters, User $user): array
    {
        return [
            'server' => null,
            'servers' => $this->serverList($servers),
            'stock' => [],
            'orders' => [],
            'history' => [],
            'summary' => ['realizedNet' => 0, 'taxesPaid' => 0, 'stockValue' => 0, 'theoreticalNet' => 0, 'soldCount' => 0],
            'characters' => $this->characterList($characters),
            'taxRate' => $this->settings->hdvTaxRate($user->id),
        ];
    }

    private function metrics(MarketOrder $order): TradeMetrics
    {
        return new TradeMetrics(new OrderFigures(
            $order->lots, $order->lot_size, $order->lot_price, $order->unit_cost, $order->tax_paid, $order->listed_at, $order->resolved_at,
        ));
    }

    /** @return array<string, mixed> */
    private function listedRow(MarketOrder $order): array
    {
        $metrics = $this->metrics($order);

        return [
            'id' => $order->id,
            'itemKey' => $order->item_key,
            'itemName' => $order->item_name,
            'catalogItemId' => $order->catalog_item_id,
            'lots' => $order->lots,
            'lotSize' => $order->lot_size,
            'units' => $metrics->units(),
            'lotPrice' => $order->lot_price,
            'unitCost' => $order->unit_cost,
            'taxPaid' => $order->tax_paid,
            'theoreticalRevenue' => $metrics->revenue(),
            'theoreticalNet' => $metrics->net(),
            'listedAt' => $order->listed_at->toIso8601String(),
            'daysListed' => $metrics->days(),
        ];
    }

    /** @return array<string, mixed> */
    private function closedRow(MarketOrder $order, ProfitabilityThresholds $thresholds): array
    {
        $metrics = $this->metrics($order);
        $sold = $order->status === MarketOrder::SOLD;

        return [
            'id' => $order->id,
            'itemName' => $order->item_name,
            'catalogItemId' => $order->catalog_item_id,
            'status' => $order->status,
            'lots' => $order->lots,
            'lotSize' => $order->lot_size,
            'lotPrice' => $order->lot_price,
            'unitCost' => $order->unit_cost,
            'taxPaid' => $order->tax_paid,
            // A withdrawn order earns nothing: only its tax is lost.
            'revenue' => $sold ? $metrics->revenue() : 0,
            'net' => $sold ? $metrics->net() : -$order->tax_paid,
            'marginPercent' => $sold ? $metrics->marginPercent() : null,
            'resolvedAt' => $order->resolved_at?->toIso8601String(),
            'daysToSell' => $sold ? $metrics->days() : null,
            // Indicative light from the net margin over the cost basis; a withdrawn order only loses its tax.
            'verdict' => $sold
                ? $thresholds->verdictFor($metrics->marginPercent(), $metrics->net())->value
                : $thresholds->verdictFor(null, -$order->tax_paid)->value,
        ];
    }

    /**
     * @param  Collection<int, Server>  $servers
     * @return array<int, array{id: int, name: string}>
     */
    private function serverList(Collection $servers): array
    {
        return $servers->map(fn (Server $s) => ['id' => $s->id, 'name' => $s->name])->values()->all();
    }

    /**
     * @param  Collection<int, Character>  $characters
     * @return array<int, array{id: int, name: string, serverId: int}>
     */
    private function characterList(Collection $characters): array
    {
        return $characters->map(fn (Character $c) => ['id' => $c->id, 'name' => $c->name, 'serverId' => $c->server_id])->values()->all();
    }
}
