<?php

namespace App\Domain\Trading;

use DateTimeInterface;

/** The numbers of a market order that the metrics need. */
final readonly class OrderFigures
{
    public function __construct(
        public int $lots,
        public int $lotSize,
        public int $lotPrice,
        public int $unitCost,
        public int $taxPaid,
        public DateTimeInterface $listedAt,
        public ?DateTimeInterface $resolvedAt = null,
    ) {}
}
