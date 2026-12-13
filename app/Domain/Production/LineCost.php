<?php

namespace App\Domain\Production;

final readonly class LineCost
{
    public function __construct(
        public int $lineId,
        public ?int $unitPrice,
        public bool $priceMissing,
        public ?int $costPerUnit,
        public int $totalQuantity,
        public int $stockQuantity,
        public int $toBuy,
        public ?int $toBuyCost,
        public bool $crafted = false,
    ) {}
}
