<?php

namespace App\Actions\Trading;

use App\Domain\Economy\SettingsRepository;
use App\Domain\Trading\PriceHistory;
use App\Domain\Trading\PricePoint;
use App\Domain\Trading\StockBook;
use App\Domain\Trading\StockEntry;
use App\Domain\Trading\TradingRepository;
use App\Models\MarketOrder;
use App\Models\PriceObservation;
use App\Models\StockLot;
use App\Models\User;

class GetItemPriceHistory
{
    public function __construct(
        private readonly TradingRepository $trading,
        private readonly SettingsRepository $settings,
    ) {}

    /**
     * Price series, statistics, orders and stock of one item on one server.
     *
     * @return array<string, mixed>
     */
    public function handle(User $user, int $serverId, string $itemKey, int $days = 90): array
    {
        $observations = $this->trading->observationsForItem($user->id, $serverId, $itemKey, now()->subDays($days));
        $orders = $this->trading->ordersForItem($user->id, $serverId, $itemKey);
        $lots = $this->trading->lotsForItem($user->id, $serverId, $itemKey);

        $book = new StockBook($lots->map(fn (StockLot $l) => new StockEntry($l->id, $l->quantity_remaining, $l->unit_cost))->values()->all());
        $stats = PriceHistory::stats($observations->map(fn (PriceObservation $o) => new PricePoint($o->unit_price, $o->observed_at))->values()->all());

        $known = $observations->last() ?? $orders->first() ?? $lots->first();
        $thresholds = $this->settings->economySettings($user->id)->thresholds;

        return [
            'item' => $known === null ? null : [
                'itemKey' => $itemKey,
                'itemName' => $known->item_name,
                'catalogItemId' => $known->catalog_item_id,
            ],
            'days' => $days,
            'observations' => $observations->map(fn (PriceObservation $o) => [
                'id' => $o->id,
                'observedAt' => $o->observed_at->toIso8601String(),
                'lotSize' => $o->lot_size,
                'lotPrice' => $o->lot_price,
                'unitPrice' => $o->unit_price,
                'source' => $o->source,
            ])->values()->all(),
            'stats' => $stats?->toArray(),
            // Listed orders (actionable) and closed orders (sold / withdrawn), in the same shapes as the trading page.
            'orders' => $orders->where('status', MarketOrder::LISTED)->map(fn (MarketOrder $o) => OrderRows::listed($o, $thresholds))->values()->all(),
            'closedOrders' => $orders->whereIn('status', [MarketOrder::SOLD, MarketOrder::WITHDRAWN])->map(fn (MarketOrder $o) => OrderRows::closed($o, $thresholds))->values()->all(),
            'stock' => ['quantity' => $book->quantity(), 'avgCost' => $book->averageUnitCost()],
        ];
    }
}
