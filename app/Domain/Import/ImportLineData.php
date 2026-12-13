<?php

namespace App\Domain\Import;

use App\Domain\Sets\ItemStatus;

/** A line the user confirmed in the preview. */
final readonly class ImportLineData
{
    public function __construct(
        public string $slotSlug,
        public int $position,
        public ?string $name,
        public ?int $purchasePrice,
        public ?int $salePrice,
        public ItemStatus $status,
        public ?int $catalogItemId = null,
        public ?string $sourceLabel = null,
    ) {}

    public function isEmpty(): bool
    {
        return $this->name === null && $this->purchasePrice === null && $this->salePrice === null;
    }
}
