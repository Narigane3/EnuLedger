<?php

namespace App\Domain\Production;

/** Everything known about the price of one item on one server. Null = nothing observed. */
final readonly class PriceQuote
{
    public function __construct(
        public ?int $last = null,
        public ?int $avg = null,
        public ?int $stockCost = null,
        public int $stockQuantity = 0,
    ) {}

    /** Market price used where the player did not choose a source (intermediate products). */
    public function market(): ?int
    {
        return $this->last ?? $this->avg ?? $this->stockCost;
    }
}
