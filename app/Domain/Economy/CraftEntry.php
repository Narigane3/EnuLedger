<?php

namespace App\Domain\Economy;

use DateTimeInterface;

/** A crafted batch that entered the stock: its cost is what the plan said at completion. */
final readonly class CraftEntry
{
    public function __construct(
        public DateTimeInterface $craftedAt,
        public int $cost,
    ) {}
}
