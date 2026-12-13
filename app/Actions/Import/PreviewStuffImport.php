<?php

namespace App\Actions\Import;

use App\Domain\Catalog\CatalogQuery;
use App\Domain\Import\ImportedLine;
use App\Domain\Import\ImportPreview;
use App\Domain\Import\ImportPreviewLine;
use App\Domain\Import\ImportTotals;
use App\Domain\Import\ParsedSheet;
use App\Domain\Import\SpreadsheetStuffParser;
use App\Domain\Sets\SlotRepository;
use App\Models\Character;
use App\Models\Slot;

class PreviewStuffImport
{
    public function __construct(
        private readonly SpreadsheetStuffParser $parser,
        private readonly SlotRepository $slots,
        private readonly CatalogQuery $catalog,
    ) {}

    /**
     * Reads the sheet and proposes lines (status, catalogue match) without writing anything.
     * Totals are recomputed here and cross-checked with the figures written in the sheet.
     */
    public function handle(Character $character, string $content): ImportPreview
    {
        $sheet = $this->parser->parse($this->toUtf8($content));
        $slotNames = $this->slots->all()->mapWithKeys(fn (Slot $slot) => [$slot->slug => $slot->name])->all();

        $lines = [];
        foreach ($sheet->lines as $index => $line) {
            $lines[] = $this->previewLine((string) $index, $line, $slotNames);
        }

        $totals = ImportTotals::fromLines($lines);

        return new ImportPreview(
            $sheet->title,
            $lines,
            $totals,
            $sheet->sheetTotals,
            [...$sheet->warnings, ...$this->crossCheck($sheet, $totals)],
        );
    }

    /**
     * @param  array<string, string>  $slotNames
     */
    private function previewLine(string $key, ImportedLine $line, array $slotNames): ImportPreviewLine
    {
        $warnings = $line->warnings;
        $catalogItemId = null;
        $catalogMatch = null;

        if ($line->name !== null) {
            $candidates = $this->catalog->findActiveEquipmentByName($line->name);
            $item = $candidates->count() === 1 ? $candidates->first() : null;

            if ($item !== null && ($line->slotSlug === null || $item->slot?->slug === $line->slotSlug)) {
                $catalogItemId = $item->id;
                $catalogMatch = $item->name;
            } elseif ($candidates->count() > 1) {
                $warnings[] = __('Several catalogue items share this name: choose one later.');
            }
        }

        return new ImportPreviewLine(
            $key,
            $line->sourceLabel,
            $line->slotSlug,
            $line->slotSlug === null ? null : ($slotNames[$line->slotSlug] ?? $line->slotSlug),
            $line->position,
            $line->name,
            $line->purchasePrice,
            $line->salePrice,
            $line->proposedStatus(),
            $catalogItemId,
            $catalogMatch,
            $warnings,
        );
    }

    /** @return list<string> */
    private function crossCheck(ParsedSheet $sheet, ImportTotals $totals): array
    {
        $warnings = [];
        $declared = $sheet->sheetTotals;

        if ($declared->invested !== null && $declared->invested !== $totals->invested) {
            $warnings[] = __('The sheet announces :sheet of purchases, the lines add up to :computed.', [
                'sheet' => number_format($declared->invested, 0, '', ' ').' K',
                'computed' => number_format($totals->invested, 0, '', ' ').' K',
            ]);
        }

        if ($declared->resale !== null && $declared->resale !== $totals->resale) {
            $warnings[] = __('The sheet announces :sheet of resales, the lines add up to :computed.', [
                'sheet' => number_format($declared->resale, 0, '', ' ').' K',
                'computed' => number_format($totals->resale, 0, '', ' ').' K',
            ]);
        }

        if ($declared->amortization !== null && $declared->amortization !== -$totals->netCost()) {
            $warnings[] = __('The sheet announces an amortization of :sheet, the lines give :computed.', [
                'sheet' => number_format($declared->amortization, 0, '', ' ').' K',
                'computed' => number_format(-$totals->netCost(), 0, '', ' ').' K',
            ]);
        }

        return $warnings;
    }

    /** Excel on Windows exports CSV in Windows-1252. */
    private function toUtf8(string $content): string
    {
        return mb_check_encoding($content, 'UTF-8') ? $content : mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
    }
}
