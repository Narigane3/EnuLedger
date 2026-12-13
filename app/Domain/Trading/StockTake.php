<?php

namespace App\Domain\Trading;

/** Result of taking units out of the stock. */
final readonly class StockTake
{
    /**
     * @param  int  $unitCost  weighted average cost per unit at the time of the take
     * @param  array<int, int>  $consumptions  lot id => units taken from that lot (FIFO)
     */
    public function __construct(
        public int $unitCost,
        public array $consumptions,
    ) {}
}
