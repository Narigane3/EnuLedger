<?php

namespace App\Domain\Purchases;

/**
 * Pure planning rules (CDC §5.9). Money is integer kamas.
 *
 * - Lines without an estimated price are "unpriced": listed, never counted.
 * - cumulativeCost runs over the priced lines in the displayed order; a line is affordable when the running
 *   total still fits in the budget (always true without a budget, and for unpriced lines).
 * - theoreticalInflow is the sum of the listing prices of the items for sale: the HDV tax is paid when listing,
 *   so nothing more is deducted when the sale happens.
 */
final class PurchasePlanner
{
    /**
     * @param  list<PlannedPurchase>  $purchases
     * @param  list<SaleWatch>  $forSale
     */
    public function plan(array $purchases, array $forSale, ?int $budget = null, PurchaseSort $sort = PurchaseSort::Suggested): PurchasePlan
    {
        $ordered = $this->sort($purchases, $sort);

        $lines = [];
        $running = 0;
        $unpriced = 0;

        foreach ($ordered as $purchase) {
            $isUnpriced = $purchase->estimatedPrice === null;

            if ($isUnpriced) {
                $unpriced++;
            } else {
                $running += $purchase->estimatedPrice;
            }

            $lines[] = new PurchaseLine(
                $purchase,
                $running,
                $isUnpriced || $budget === null || $running <= $budget,
                $isUnpriced,
            );
        }

        $inflow = array_sum(array_map(fn (SaleWatch $sale) => $sale->salePrice, $forSale));

        $toFund = $budget === null ? null : max(0, $running - $budget);

        return new PurchasePlan($lines, new PurchaseIndicators(
            estimatedCost: $running,
            unpricedCount: $unpriced,
            budget: $budget,
            remainingToFund: $toFund,
            theoreticalInflow: $inflow,
            remainingToFundAfterSales: $toFund === null ? null : max(0, $toFund - $inflow),
            budgetLeft: $budget === null ? null : $budget - $running,
        ));
    }

    /**
     * @param  list<PlannedPurchase>  $purchases
     * @return list<PlannedPurchase>
     */
    private function sort(array $purchases, PurchaseSort $sort): array
    {
        $nullLast = fn (?int $value, bool $desc = false): int => $value === null ? PHP_INT_MAX : ($desc ? -$value : $value);

        usort($purchases, fn (PlannedPurchase $a, PlannedPurchase $b) => match ($sort) {
            PurchaseSort::Suggested => [$nullLast($a->priority), $nullLast($a->estimatedPrice), $a->name, $a->setItemId]
                <=> [$nullLast($b->priority), $nullLast($b->estimatedPrice), $b->name, $b->setItemId],
            PurchaseSort::Priority => [$nullLast($a->priority), $a->name, $a->setItemId]
                <=> [$nullLast($b->priority), $b->name, $b->setItemId],
            PurchaseSort::PriceAsc => [$nullLast($a->estimatedPrice), $a->name, $a->setItemId]
                <=> [$nullLast($b->estimatedPrice), $b->name, $b->setItemId],
            PurchaseSort::PriceDesc => [$nullLast($a->estimatedPrice, true), $a->name, $a->setItemId]
                <=> [$nullLast($b->estimatedPrice, true), $b->name, $b->setItemId],
            PurchaseSort::Slot => [$a->slotName, $nullLast($a->priority), $a->name, $a->setItemId]
                <=> [$b->slotName, $nullLast($b->priority), $b->name, $b->setItemId],
        });

        return $purchases;
    }
}
