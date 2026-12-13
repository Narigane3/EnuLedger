<?php

namespace App\Actions\Trading;

use App\Domain\Economy\SettingsRepository;
use App\Domain\Trading\OrderFigures;
use App\Domain\Trading\PriceHistory;
use App\Domain\Trading\PricePoint;
use App\Domain\Trading\StockBook;
use App\Domain\Trading\StockEntry;
use App\Domain\Trading\TradeMetrics;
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
            'orders' => $orders->map(function (MarketOrder $o) use ($thresholds) {
                $m = new TradeMetrics(new OrderFigures($o->lots, $o->lot_size, $o->lot_price, $o->unit_cost, $o->tax_paid, $o->listed_at, $o->resolved_at));

                return [
                    'id' => $o->id,
                    'status' => $o->status,
                    'lots' => $o->lots,
                    'lotSize' => $o->lot_size,
                    'lotPrice' => $o->lot_price,
                    'unitCost' => $o->unit_cost,
                    'taxPaid' => $o->tax_paid,
                    'revenue' => $m->revenue(),
                    'net' => $o->status === MarketOrder::WITHDRAWN ? -$o->tax_paid : $m->net(),
                    // Listed orders are judged on their theoretical net margin, withdrawn ones only lose the tax.
                    'verdict' => $o->status === MarketOrder::WITHDRAWN
                        ? $thresholds->verdictFor(null, -$o->tax_paid)->value
                        : $thresholds->verdictFor($m->marginPercent(), $m->net())->value,
                    'listedAt' => $o->listed_at->toIso8601String(),
                    'resolvedAt' => $o->resolved_at?->toIso8601String(),
                ];
            })->values()->all(),
            'stock' => ['quantity' => $book->quantity(), 'avgCost' => $book->averageUnitCost()],
        ];
    }
}
