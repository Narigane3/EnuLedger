<?php

namespace App\Domain\Trading;

use App\Domain\Trading\Exceptions\InsufficientStock;

/**
 * Remaining stock of one item on one server. The cost of what leaves the stock is the WEIGHTED AVERAGE
 * cost of everything in it (CDC F11.3), while the lots are consumed oldest first.
 */
final class StockBook
{
    /** @param array<int, StockEntry> $entries oldest first */
    public function __construct(private readonly array $entries) {}

    public function quantity(): int
    {
        return array_sum(array_map(fn (StockEntry $e) => $e->remaining, $this->entries));
    }

    public function value(): int
    {
        return array_sum(array_map(fn (StockEntry $e) => $e->remaining * $e->unitCost, $this->entries));
    }

    public function averageUnitCost(): int
    {
        $quantity = $this->quantity();

        return $quantity === 0 ? 0 : (int) round($this->value() / $quantity);
    }

    /**
     * @throws InsufficientStock
     */
    public function take(int $units): StockTake
    {
        if ($units < 1 || $units > $this->quantity()) {
            throw InsufficientStock::for($units, $this->quantity());
        }

        $cost = $this->averageUnitCost();
        $left = $units;
        $consumptions = [];

        foreach ($this->entries as $entry) {
            if ($left === 0) {
                break;
            }

            $taken = min($entry->remaining, $left);
            if ($taken > 0) {
                $consumptions[$entry->id] = $taken;
                $left -= $taken;
            }
        }

        return new StockTake($cost, $consumptions);
    }
}
