<?php

namespace App\Domain\Production;

/**
 * Cost of producing a plan (CDC §5.12). Pure: prices and recipes are handed in.
 *
 * A missing price is never silently counted as zero: the line is flagged `priceMissing` and the whole plan
 * `incomplete`. A harvested ingredient costs nothing unless the plan values harvested resources at market price.
 */
final class ProductionCostCalculator
{
    private const MAX_DEPTH = 3;

    public function calculate(PlanInput $plan, PriceBook $prices, RecipeLookup $recipes): PlanCost
    {
        $quantity = max(1, $plan->quantity);
        $materials = 0;
        $missing = 0;
        $toBuyTotal = 0;
        $lines = [];

        foreach ($plan->lines as $line) {
            $quote = $prices->quote($line->key);
            $crafted = false;
            $unitPrice = null;

            if ($line->craftIntermediate && $recipes->recipeFor($line->key) !== null) {
                $crafted = true;
                [$cost, $gaps] = $this->intermediateCost($line->key, $prices, $recipes, 1, [$line->key => true]);
                $unitPrice = $gaps === 0 ? $cost : null;
            } else {
                $unitPrice = $this->priceFor($line, $quote);
            }

            $needsPrice = $this->needsPrice($line, $plan->valueHarvested);
            $priceMissing = $needsPrice && $unitPrice === null;
            $costPerUnit = $priceMissing ? null : $this->lineCost($line, $unitPrice ?? 0, $plan->valueHarvested);

            if ($priceMissing) {
                $missing++;
            } else {
                $materials += $costPerUnit;
            }

            $total = $line->quantityPerUnit * $quantity;
            $boughtNeeded = self::boughtQuantity($line, $total);
            $toBuy = $crafted ? 0 : max(0, $boughtNeeded - $quote->stockQuantity);
            $toBuyCost = $unitPrice === null ? null : $toBuy * $unitPrice;
            $toBuyTotal += $toBuyCost ?? 0;

            $lines[] = new LineCost($line->id, $unitPrice, $priceMissing, $costPerUnit, $total, $quote->stockQuantity, $toBuy, $toBuyCost, $crafted);
        }

        $annexPerUnit = (int) round(($plan->toolCost + $plan->travelCost) / $quantity);

        return new PlanCost(
            materialsPerUnit: $materials,
            annexPerUnit: $annexPerUnit,
            unitCost: $materials + $annexPerUnit,
            totalCost: $materials * $quantity + $plan->toolCost + $plan->travelCost,
            incomplete: $missing > 0,
            missingCount: $missing,
            toBuyCost: $toBuyTotal,
            lines: $lines,
        );
    }

    private function priceFor(LineInput $line, PriceQuote $quote): ?int
    {
        return match ($line->priceSource) {
            PriceSource::Last => $quote->last,
            PriceSource::Avg => $quote->avg,
            PriceSource::Stock => $quote->stockQuantity > 0 ? $quote->stockCost : null,
            PriceSource::Manual => $line->manualUnitPrice,
        };
    }

    /** Does the cost of this line depend on a unit price? Free harvest does not. */
    private function needsPrice(LineInput $line, bool $valueHarvested): bool
    {
        return match ($line->supplyMode) {
            SupplyMode::Buy => true,
            SupplyMode::Harvest => $valueHarvested,
            SupplyMode::Mixed => $valueHarvested || $line->harvestedShare < 100,
        };
    }

    private function lineCost(LineInput $line, int $unitPrice, bool $valueHarvested): int
    {
        $full = $line->quantityPerUnit * $unitPrice;

        return match ($line->supplyMode) {
            SupplyMode::Buy => $full,
            SupplyMode::Harvest => $valueHarvested ? $full : 0,
            SupplyMode::Mixed => (int) round($full * (100 - $line->harvestedShare) / 100)
                + ($valueHarvested ? (int) round($full * $line->harvestedShare / 100) : 0),
        };
    }

    /** Units that must be bought for the whole plan (harvested units are not bought). */
    public static function boughtQuantity(LineInput $line, int $total): int
    {
        return match ($line->supplyMode) {
            SupplyMode::Buy => $total,
            SupplyMode::Harvest => 0,
            SupplyMode::Mixed => (int) ceil($total * (100 - $line->harvestedShare) / 100),
        };
    }

    /**
     * Cost of making ONE unit of an intermediate product: its own ingredients at market price; an ingredient with
     * no price that has a recipe of its own is crafted in turn (depth <= 3, cycle-safe).
     *
     * @param  array<string, true>  $path  items being crafted on the way down (cycle guard)
     * @return array{0: int, 1: int} [cost, number of ingredients without any price]
     */
    private function intermediateCost(string $key, PriceBook $prices, RecipeLookup $recipes, int $depth, array $path): array
    {
        $cost = 0;
        $gaps = 0;

        foreach ($recipes->recipeFor($key) ?? [] as $ingredient) {
            $price = $prices->quote($ingredient->key)->market();

            if ($price === null && $depth < self::MAX_DEPTH && ! isset($path[$ingredient->key]) && $recipes->recipeFor($ingredient->key) !== null) {
                [$sub, $subGaps] = $this->intermediateCost($ingredient->key, $prices, $recipes, $depth + 1, $path + [$ingredient->key => true]);
                $price = $subGaps === 0 ? $sub : null;
            }

            if ($price === null) {
                $gaps++;

                continue;
            }

            $cost += $price * $ingredient->quantity;
        }

        return [$cost, $gaps];
    }
}
