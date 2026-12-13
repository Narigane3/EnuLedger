<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Economy\ClosedOrderEntry;
use App\Domain\Economy\CraftEntry;
use App\Domain\Economy\EconomyReport;
use App\Domain\Economy\StuffEntry;
use App\Domain\Sets\ItemStatus;
use App\Domain\Trading\OrderFigures;
use App\Domain\Trading\TradeMetrics;
use App\Models\MarketOrder;
use App\Models\SetItem;
use App\Models\StockLot;
use DateTimeInterface;

class EloquentEconomyReport implements EconomyReport
{
    public function stuffEntries(int $userId, ?int $serverId, DateTimeInterface $since): array
    {
        return SetItem::query()
            ->whereHas('equipmentSet.character', function ($query) use ($userId, $serverId) {
                $query->where('user_id', $userId)->when($serverId, fn ($q) => $q->where('server_id', $serverId));
            })
            ->where(function ($query) use ($since) {
                $query->where('purchased_at', '>=', $since)
                    ->orWhere('sold_at', '>=', $since)
                    ->orWhere('listed_at', '>=', $since);
            })
            ->get(['id', 'status', 'purchase_price', 'purchased_at', 'sale_price', 'sold_at', 'tax_paid', 'listed_at'])
            ->map(fn (SetItem $item) => new StuffEntry(
                purchasePrice: (int) $item->purchase_price,
                purchasedAt: $item->purchased_at,
                sold: $item->status === ItemStatus::Sold,
                salePrice: (int) $item->sale_price,
                soldAt: $item->sold_at,
                taxPaid: $item->tax_paid,
                listedAt: $item->listed_at,
                owned: $item->status->isOwned(),
            ))
            ->values()
            ->all();
    }

    public function closedOrders(int $userId, ?int $serverId, DateTimeInterface $since): array
    {
        return MarketOrder::query()
            ->where('user_id', $userId)
            ->when($serverId, fn ($q) => $q->where('server_id', $serverId))
            ->whereIn('status', [MarketOrder::SOLD, MarketOrder::WITHDRAWN])
            ->where('resolved_at', '>=', $since)
            ->get()
            ->map(function (MarketOrder $order) {
                $net = $order->status === MarketOrder::SOLD
                    ? (new TradeMetrics(new OrderFigures($order->lots, $order->lot_size, $order->lot_price, $order->unit_cost, $order->tax_paid, $order->listed_at, $order->resolved_at)))->net()
                    : -$order->tax_paid;

                return new ClosedOrderEntry($order->resolved_at, $net, $order->tax_paid);
            })
            ->values()
            ->all();
    }

    public function craftedBatches(int $userId, ?int $serverId, DateTimeInterface $since): array
    {
        return StockLot::query()
            ->where('user_id', $userId)
            ->when($serverId, fn ($q) => $q->where('server_id', $serverId))
            ->where('source', 'craft')
            ->where('acquired_at', '>=', $since)
            ->get(['quantity_initial', 'unit_cost', 'acquired_at'])
            ->map(fn (StockLot $lot) => new CraftEntry($lot->acquired_at, $lot->quantity_initial * $lot->unit_cost))
            ->values()
            ->all();
    }
}
