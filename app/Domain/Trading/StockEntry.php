<?php

namespace App\Domain\Trading;

/** One remaining stock lot, as the StockBook sees it. */
final readonly class StockEntry
{
    public function __construct(
        public int $id,
        public int $remaining,
        public int $unitCost,
    ) {}
}
