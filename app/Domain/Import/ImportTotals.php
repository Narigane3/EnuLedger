<?php

namespace App\Domain\Import;

use App\Domain\Sets\ItemStatus;

/**
 * Totals of an import preview, same rules as the ledger: invested = purchase prices of owned lines,
 * resale = sale prices of sold lines (the sheet figure is taken as is, no HDV tax), net cost = invested - resale.
 */
final readonly class ImportTotals
{
    public function __construct(
        public int $invested = 0,
        public int $resale = 0,
    ) {}

    /** @param iterable<ImportPreviewLine> $lines */
    public static function fromLines(iterable $lines): self
    {
        $invested = 0;
        $resale = 0;

        foreach ($lines as $line) {
            if ($line->status->isOwned()) {
                $invested += $line->purchasePrice ?? 0;
            }

            if ($line->status === ItemStatus::Sold) {
                $resale += $line->salePrice ?? 0;
            }
        }

        return new self($invested, $resale);
    }

    public function netCost(): int
    {
        return $this->invested - $this->resale;
    }

    /** @return array{invested: int, resale: int, netCost: int} */
    public function toArray(): array
    {
        return ['invested' => $this->invested, 'resale' => $this->resale, 'netCost' => $this->netCost()];
    }
}
