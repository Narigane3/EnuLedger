<?php

namespace App\Domain\Import;

/**
 * Writes sets in the same layout as the player's spreadsheet, so an export can be re-imported:
 * title row, header, one row per place ("Anneau", "Anneau 2", "Dofus 3"...), "total" row and an
 * Amortissement row (resale - invested). Delimiter ";", UTF-8 with BOM, CRLF (opens cleanly in Excel).
 */
final class SetCsvExporter
{
    private const DELIMITER = ';';

    /**
     * @param  array<int, array{title: string, lines: array<int, ExportLine>}>  $sheets  several sheets are separated by a blank line
     */
    public function export(array $sheets): string
    {
        $rows = [];

        foreach ($sheets as $index => $sheet) {
            if ($index > 0) {
                $rows[] = [];
            }

            $invested = 0;
            $resale = 0;
            $rows[] = ['', $sheet['title']];
            $rows[] = ['Emplacement', 'Équipements', 'Prix achat', 'Prix de revente'];

            foreach ($sheet['lines'] as $line) {
                $invested += $line->purchasePrice ?? 0;
                $resale += $line->salePrice ?? 0;
                $rows[] = [
                    $this->label($line),
                    $line->name ?? '',
                    $this->price($line->purchasePrice),
                    $this->price($line->salePrice),
                ];
            }

            $rows[] = ['', 'total', $this->price($invested), $this->price($resale)];
            $rows[] = ['', 'Amortissement', ($resale - $invested < 0 ? '-' : '').$this->price(abs($resale - $invested))];
        }

        return "\xEF\xBB\xBF".implode("\r\n", array_map($this->line(...), $rows))."\r\n";
    }

    public function label(ExportLine $line): string
    {
        $base = SlotLabelMatcher::LABELS[$line->slotSlug] ?? $line->slotSlug;

        return $line->slotSlug === 'dofus' || $line->position > 1 ? "$base {$line->position}" : $base;
    }

    private function price(?int $value): string
    {
        return $value === null ? '' : number_format($value, 0, '', ' ').' K';
    }

    /** @param list<string> $cells */
    private function line(array $cells): string
    {
        return implode(self::DELIMITER, array_map(function (string $cell): string {
            return preg_match('/[;"\r\n]/', $cell) === 1 ? '"'.str_replace('"', '""', $cell).'"' : $cell;
        }, $cells));
    }
}
