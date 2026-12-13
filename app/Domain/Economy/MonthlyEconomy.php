<?php

namespace App\Domain\Economy;

use DateTimeInterface;

/**
 * Month-by-month economic result of a player (CDC §5.13 "vue économique globale"). Pure.
 *
 * Choices (kept consistent with LedgerTotals, see the sets ledger):
 * - stuffSpent: purchase prices of items bought that month.
 * - stuffResold: net resale (sale price - taxes paid) of items sold that month.
 * - stuffNet = spent - resold + taxes paid on items not sold, the tax being attributed to the month of the listing.
 * - tradingNet: realized net of the orders resolved that month (sold: revenue - tax - cost; withdrawn: -tax).
 * - productionCost is informative only: the cost of what was crafted goes into the stock and is realized through the
 *   trades, so it is NOT part of the total (it would be counted twice).
 * - total = tradingNet - stuffNet (positive = the player gained money over the month).
 */
final class MonthlyEconomy
{
    /**
     * @param  list<string>  $months  'Y-m' keys, in display order
     * @param  array<int, StuffEntry>  $stuff
     * @param  array<int, ClosedOrderEntry>  $orders
     * @param  array<int, CraftEntry>  $crafts
     * @return list<array{month: string, stuffSpent: int, stuffResold: int, stuffNet: int, tradingNet: int, tradingTaxes: int, productionCost: int, total: int}>
     */
    public static function build(array $months, array $stuff, array $orders, array $crafts): array
    {
        $rows = [];
        foreach ($months as $month) {
            $rows[$month] = ['month' => $month, 'stuffSpent' => 0, 'stuffResold' => 0, 'stuffNet' => 0, 'tradingNet' => 0, 'tradingTaxes' => 0, 'productionCost' => 0, 'total' => 0];
        }

        $unsoldTax = array_fill_keys($months, 0);

        foreach ($stuff as $entry) {
            if ($entry->owned && $entry->purchasedAt !== null && isset($rows[self::key($entry->purchasedAt)])) {
                $rows[self::key($entry->purchasedAt)]['stuffSpent'] += $entry->purchasePrice;
            }

            if ($entry->sold && $entry->soldAt !== null && isset($rows[self::key($entry->soldAt)])) {
                $rows[self::key($entry->soldAt)]['stuffResold'] += $entry->salePrice - $entry->taxPaid;
            }

            if (! $entry->sold && $entry->taxPaid > 0) {
                $at = $entry->listedAt ?? $entry->purchasedAt;
                if ($at !== null && isset($unsoldTax[self::key($at)])) {
                    $unsoldTax[self::key($at)] += $entry->taxPaid;
                }
            }
        }

        foreach ($orders as $order) {
            $key = self::key($order->resolvedAt);
            if (isset($rows[$key])) {
                $rows[$key]['tradingNet'] += $order->net;
                $rows[$key]['tradingTaxes'] += $order->taxPaid;
            }
        }

        foreach ($crafts as $craft) {
            $key = self::key($craft->craftedAt);
            if (isset($rows[$key])) {
                $rows[$key]['productionCost'] += $craft->cost;
            }
        }

        foreach ($rows as $month => &$row) {
            $row['stuffNet'] = $row['stuffSpent'] - $row['stuffResold'] + $unsoldTax[$month];
            $row['total'] = $row['tradingNet'] - $row['stuffNet'];
        }
        unset($row);

        return array_values($rows);
    }

    /** @return list<string> the last $count months ('Y-m'), oldest first, ending with the month of $now */
    public static function lastMonths(DateTimeInterface $now, int $count): array
    {
        $first = (new \DateTimeImmutable($now->format('Y-m-01')));
        $months = [];

        for ($i = $count - 1; $i >= 0; $i--) {
            $months[] = $first->modify("-{$i} months")->format('Y-m');
        }

        return $months;
    }

    private static function key(DateTimeInterface $date): string
    {
        return $date->format('Y-m');
    }
}
