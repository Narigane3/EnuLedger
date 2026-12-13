<?php

namespace App\Domain\Economy;

/**
 * Profitability indicators of selling a product (CDC §5.13). Pure. The HDV tax is paid on the listing price (same rule
 * as HdvTax), so the net revenue of one unit is price - tax(price).
 *
 * The result is indicative: the cost and the price come from prices typed by the player. An incomplete cost (missing
 * ingredient prices) never gets a verdict.
 */
final class ProfitabilityCalculator
{
    public function calculate(
        int $unitCost,
        int $expectedUnitPrice,
        float $taxRate,
        ProfitabilityThresholds $thresholds,
        int $quantity = 1,
        ?int $totalMinutes = null,
        bool $incomplete = false,
    ): Profitability {
        $quantity = max(1, $quantity);
        $tax = HdvTax::compute($expectedUnitPrice, $taxRate);
        $net = $expectedUnitPrice - $tax;
        $margin = $net - $unitCost;
        $total = $margin * $quantity;
        $percent = $unitCost === 0 ? null : round($margin / $unitCost * 100, 2);

        return new Profitability(
            expectedUnitPrice: $expectedUnitPrice,
            taxRate: $taxRate,
            taxPerUnit: $tax,
            netRevenuePerUnit: $net,
            unitCost: $unitCost,
            marginPerUnit: $margin,
            marginTotal: $total,
            marginPercent: $percent,
            marginPerHour: $totalMinutes !== null && $totalMinutes > 0 ? (int) round($total / ($totalMinutes / 60)) : null,
            breakEvenPrice: $this->breakEvenPrice($unitCost, $taxRate),
            verdict: $incomplete ? Verdict::Unknown : $thresholds->verdictFor($percent, $margin),
            thresholds: $thresholds,
            pricePlus10: $this->marginAt($this->scale($expectedUnitPrice, 1.1), $unitCost, $taxRate),
            priceMinus10: $this->marginAt($this->scale($expectedUnitPrice, 0.9), $unitCost, $taxRate),
            costPlus10: $this->marginAt($expectedUnitPrice, $this->scale($unitCost, 1.1), $taxRate),
            costMinus10: $this->marginAt($expectedUnitPrice, $this->scale($unitCost, 0.9), $taxRate),
            incomplete: $incomplete,
        );
    }

    /**
     * Smallest integer price whose net revenue (after the HDV tax and its rounding) reaches the cost. Null when the
     * tax would take everything (rate of 100 % or more) so that no price can ever pay for the cost.
     */
    public function breakEvenPrice(int $unitCost, float $taxRate): ?int
    {
        if ($unitCost <= 0) {
            return 0;
        }

        if ($taxRate >= 100) {
            return null;
        }

        $price = (int) ceil($unitCost / (1 - $taxRate / 100));

        while ($price > 0 && $this->net($price - 1, $taxRate) >= $unitCost) {
            $price--;
        }

        while ($this->net($price, $taxRate) < $unitCost) {
            $price++;
        }

        return $price;
    }

    private function net(int $price, float $taxRate): int
    {
        return $price - HdvTax::compute($price, $taxRate);
    }

    private function marginAt(int $price, int $cost, float $taxRate): int
    {
        return $this->net($price, $taxRate) - $cost;
    }

    private function scale(int $amount, float $factor): int
    {
        return (int) round($amount * $factor);
    }
}
