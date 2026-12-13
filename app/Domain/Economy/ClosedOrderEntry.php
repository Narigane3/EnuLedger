<?php

namespace App\Domain\Economy;

use DateTimeInterface;

/** A resolved market order: sold (net = revenue - tax - cost) or withdrawn (net = -tax). */
final readonly class ClosedOrderEntry
{
    public function __construct(
        public DateTimeInterface $resolvedAt,
        public int $net,
        public int $taxPaid,
    ) {}
}
