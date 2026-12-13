<?php

namespace App\Actions\Trading;

use App\Domain\Economy\ProfitabilityThresholds;
use App\Domain\Trading\OrderFigures;
use App\Domain\Trading\TradeMetrics;
use App\Models\MarketOrder;

/**
 * Props shape of a market order: one definition shared by the trading page and the item price history page,
 * so both pages always give the frontend the same fields.
 */
final class OrderRows
{
    public static function metrics(MarketOrder $order): TradeMetrics
    {
        return new TradeMetrics(new OrderFigures(
            $order->lots, $order->lot_size, $order->lot_price, $order->unit_cost, $order->tax_paid, $order->listed_at, $order->resolved_at,
        ));
    }

    /** @return array<string, mixed> */
    public static function listed(MarketOrder $order, ProfitabilityThresholds $thresholds): array
    {
        $metrics = self::metrics($order);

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
            'status' => $order->status,
            // Indicative light on the THEORETICAL net margin (the order is not sold yet).
            'verdict' => $thresholds->verdictFor($metrics->marginPercent(), $metrics->net())->value,
        ];
    }

    /** @return array<string, mixed> */
    public static function closed(MarketOrder $order, ProfitabilityThresholds $thresholds): array
    {
        $metrics = self::metrics($order);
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
}
