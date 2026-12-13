<?php

namespace App\Domain\Import;

use App\Domain\Sets\ItemStatus;

final readonly class ImportPreviewLine
{
    /** @param list<string> $warnings */
    public function __construct(
        public string $key,
        public string $sourceLabel,
        public ?string $slotSlug,
        public ?string $slotName,
        public int $position,
        public ?string $name,
        public ?int $purchasePrice,
        public ?int $salePrice,
        public ItemStatus $status,
        public ?int $catalogItemId = null,
        public ?string $catalogMatch = null,
        public array $warnings = [],
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'sourceLabel' => $this->sourceLabel,
            'slotSlug' => $this->slotSlug,
            'slotName' => $this->slotName,
            'position' => $this->position,
            'name' => $this->name,
            'purchasePrice' => $this->purchasePrice,
            'salePrice' => $this->salePrice,
            'status' => $this->status->value,
            'catalogItemId' => $this->catalogItemId,
            'catalogMatch' => $this->catalogMatch,
            'warnings' => $this->warnings,
        ];
    }
}
