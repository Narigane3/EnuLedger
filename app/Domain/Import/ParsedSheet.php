<?php

namespace App\Domain\Import;

final readonly class ParsedSheet
{
    /**
     * @param  list<ImportedLine>  $lines
     * @param  list<string>  $warnings
     */
    public function __construct(
        public string $title,
        public array $lines,
        public SheetTotals $sheetTotals,
        public array $warnings = [],
    ) {}
}
