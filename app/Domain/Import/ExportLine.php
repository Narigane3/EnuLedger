<?php

namespace App\Domain\Import;

final readonly class ExportLine
{
    public function __construct(
        public string $slotSlug,
        public int $position,
        public ?string $name,
        public ?int $purchasePrice,
        public ?int $salePrice,
    ) {}
}
