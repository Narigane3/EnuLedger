<?php

namespace App\Domain\Import;

/** Totals written in the spreadsheet itself. Only used to cross-check the recomputed ones. */
final readonly class SheetTotals
{
    public function __construct(
        public ?int $invested = null,
        public ?int $resale = null,
        public ?int $amortization = null,
    ) {}

    public function isEmpty(): bool
    {
        return $this->invested === null && $this->resale === null && $this->amortization === null;
    }

    /** @return array{invested: int|null, resale: int|null, amortization: int|null} */
    public function toArray(): array
    {
        return ['invested' => $this->invested, 'resale' => $this->resale, 'amortization' => $this->amortization];
    }
}
