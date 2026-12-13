<?php

namespace App\Domain\Import;

final readonly class ImportPreview
{
    /**
     * @param  list<ImportPreviewLine>  $lines
     * @param  list<string>  $warnings
     */
    public function __construct(
        public string $setName,
        public array $lines,
        public ImportTotals $totals,
        public SheetTotals $sheetTotals,
        public array $warnings = [],
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'setName' => $this->setName,
            'lines' => array_map(fn (ImportPreviewLine $l) => $l->toArray(), $this->lines),
            'totals' => $this->totals->toArray(),
            'sheetTotals' => $this->sheetTotals->isEmpty() ? null : $this->sheetTotals->toArray(),
            'warnings' => $this->warnings,
        ];
    }
}
