<?php

namespace App\Domain\Import;

use App\Domain\Sets\ItemStatus;

/** One parsed spreadsheet line, before it is checked against the database. */
final readonly class ImportedLine
{
    /** @param list<string> $warnings */
    public function __construct(
        public string $sourceLabel,
        public ?string $slotSlug,
        public int $position,
        public ?string $name,
        public ?int $purchasePrice,
        public ?int $salePrice,
        public array $warnings = [],
    ) {}

    public function isEmpty(): bool
    {
        return $this->name === null && $this->purchasePrice === null && $this->salePrice === null;
    }

    /** Status proposed in the preview (the user can change it): sale price -> sold, purchase price -> bought. */
    public function proposedStatus(): ItemStatus
    {
        return match (true) {
            $this->name === null => ItemStatus::ToBuy,
            $this->salePrice !== null => ItemStatus::Sold,
            $this->purchasePrice !== null => ItemStatus::Bought,
            default => ItemStatus::ToBuy,
        };
    }
}
