<?php

namespace App\Domain\Trading;

use DateTimeInterface;

final readonly class PricePoint
{
    public function __construct(
        public int $unitPrice,
        public DateTimeInterface $observedAt,
    ) {}
}
