<?php

namespace App\Domain\Economy;

use DateTimeInterface;

/** The money facts of one set item that the monthly overview needs (amounts in integer kamas). */
final readonly class StuffEntry
{
    public function __construct(
        public int $purchasePrice,
        public ?DateTimeInterface $purchasedAt,
        public bool $sold,
        public int $salePrice,
        public ?DateTimeInterface $soldAt,
        public int $taxPaid,
        public ?DateTimeInterface $listedAt,
        /** True when the item was ever owned (it counts as invested). */
        public bool $owned,
    ) {}
}
