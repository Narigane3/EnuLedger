<?php

namespace App\Domain\Import;

use App\Domain\Shared\Kamas;

/**
 * Reads the spreadsheet a player keeps for one stuff (CSV export of "Dofus-stuf"):
 * a title row, a header row (Emplacement, Équipements, Prix achat, Prix de revente), one row per place,
 * a "total" row and an optional "Amortissement" cell. Tolerant on purpose: delimiter, BOM, quotes,
 * typos in labels, unused leading columns. Pure, no database.
 */
final class SpreadsheetStuffParser
{
    public const DEFAULT_TITLE = 'Import tableur';

    public function parse(string $content): ParsedSheet
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
        $rows = $this->readRows($content, $this->detectDelimiter($content));
        $warnings = [];

        $headerIndex = $this->findHeader($rows);
        $columns = ['slot' => 0, 'name' => 1, 'purchase' => 2, 'sale' => 3];

        if ($headerIndex === null) {
            $warnings[] = $this->t('Header row not found: columns are assumed to be place, item, purchase price, resale price.');
        } else {
            $columns = $this->columnsFrom($rows[$headerIndex]);
        }

        $title = $this->findTitle($rows, $headerIndex);
        $lines = [];
        $used = [];
        $invested = null;
        $resale = null;
        $amortization = $this->findAmortization($rows);

        foreach ($rows as $index => $row) {
            if ($headerIndex !== null && $index <= $headerIndex) {
                continue;
            }

            if ($headerIndex === null && $index === 0 && $this->nonEmptyCount($row) <= 1 && $title !== self::DEFAULT_TITLE) {
                continue;
            }

            $label = trim($row[$columns['slot']] ?? '');
            $name = $this->clean($row[$columns['name']] ?? '');
            $purchaseCell = trim($row[$columns['purchase']] ?? '');
            $saleCell = trim($row[$columns['sale']] ?? '');

            if ($label === '' && SlotLabelMatcher::normalize($name ?? '') === 'total') {
                $invested = Kamas::parse($purchaseCell);
                $resale = Kamas::parse($saleCell);

                continue;
            }

            if ($label === '' && $name === null && $purchaseCell === '' && $saleCell === '') {
                continue;
            }

            if ($label === '' && str_starts_with(SlotLabelMatcher::normalize($name ?? ''), 'amortissement')) {
                continue;
            }

            $lineWarnings = [];
            $match = SlotLabelMatcher::match($label);
            $slug = $match['slug'];
            $position = 1;

            if ($slug === null) {
                if ($label === '' && $name === null) {
                    continue;
                }

                $lineWarnings[] = $this->t('Unknown place ":label".', ['label' => $label === '' ? '?' : $label]);
            } else {
                $position = $this->resolvePosition($slug, $match['position'], $used, $lineWarnings);
            }

            $purchase = $this->price($purchaseCell, $lineWarnings);
            $sale = $this->price($saleCell, $lineWarnings);

            $lines[] = new ImportedLine($label, $slug, $position, $name, $purchase, $sale, $lineWarnings);
        }

        if ($lines === []) {
            $warnings[] = $this->t('No line could be read in this file.');
        }

        return new ParsedSheet($title, $lines, new SheetTotals($invested, $resale, $amortization), $warnings);
    }

    /**
     * @param  array<string, array<int, true>>  $used
     * @param  list<string>  $warnings
     */
    private function resolvePosition(string $slug, ?int $wanted, array &$used, array &$warnings): int
    {
        $max = SlotLabelMatcher::CAPACITY[$slug] ?? 1;
        $taken = $used[$slug] ?? [];
        $position = $wanted;

        if ($position === null || isset($taken[$position])) {
            $position = 1;

            while (isset($taken[$position])) {
                $position++;
            }
        }

        $used[$slug][$position] = true;

        if ($position > $max) {
            $warnings[] = $this->t('Too many items for this place (maximum :max).', ['max' => $max]);
        }

        return $position;
    }

    /** @param list<string> $warnings */
    private function price(string $cell, array &$warnings): ?int
    {
        if (trim($cell) === '') {
            return null;
        }

        $value = Kamas::parse($cell);

        if ($value === null) {
            $warnings[] = $this->t('Unreadable price ":cell".', ['cell' => $cell]);

            return null;
        }

        return $value === 0 ? null : $value;
    }

    /** @param array<string, string|int> $replace */
    private function t(string $key, array $replace = []): string
    {
        $text = __($key, $replace);

        return is_string($text) ? $text : $key;
    }

    private function clean(string $value): ?string
    {
        $value = trim($value);

        return $value === '' ? null : $value;
    }

    /** @param list<list<string>> $rows */
    private function findHeader(array $rows): ?int
    {
        foreach ($rows as $index => $row) {
            $cells = array_map(SlotLabelMatcher::normalize(...), $row);
            $hasSlot = in_array('emplacement', $cells, true);
            $hasPurchase = (bool) array_filter($cells, fn (string $c) => str_contains($c, 'achat'));

            if ($hasSlot && $hasPurchase) {
                return $index;
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $header
     * @return array{slot: int, name: int, purchase: int, sale: int}
     */
    private function columnsFrom(array $header): array
    {
        $columns = ['slot' => 0, 'name' => 1, 'purchase' => 2, 'sale' => 3];

        foreach ($header as $index => $cell) {
            $n = SlotLabelMatcher::normalize($cell);

            if ($n === 'emplacement') {
                $columns['slot'] = $index;
            } elseif (str_starts_with($n, 'equipement') || str_starts_with($n, 'objet') || $n === 'nom') {
                $columns['name'] = $index;
            } elseif (str_contains($n, 'achat')) {
                $columns['purchase'] = $index;
            } elseif (str_contains($n, 'vente')) {
                $columns['sale'] = $index;
            }
        }

        return $columns;
    }

    /** @param list<list<string>> $rows */
    private function findTitle(array $rows, ?int $headerIndex): string
    {
        $limit = $headerIndex ?? 1;

        for ($i = 0; $i < $limit && $i < count($rows); $i++) {
            $cells = array_values(array_filter(array_map('trim', $rows[$i]), fn (string $c) => $c !== ''));

            if (count($cells) === 1) {
                return $cells[0];
            }
        }

        return self::DEFAULT_TITLE;
    }

    /** @param list<list<string>> $rows */
    private function findAmortization(array $rows): ?int
    {
        foreach ($rows as $row) {
            foreach ($row as $index => $cell) {
                if (str_starts_with(SlotLabelMatcher::normalize($cell), 'amortissement')) {
                    for ($next = $index + 1; $next < count($row); $next++) {
                        if (trim($row[$next]) !== '') {
                            return $this->signedKamas($row[$next]);
                        }
                    }
                }
            }
        }

        return null;
    }

    private function signedKamas(string $cell): ?int
    {
        $cell = trim($cell);
        $negative = str_starts_with($cell, '-') || str_starts_with($cell, '−');
        $value = Kamas::parse(ltrim($cell, '-−+ '));

        return $value === null ? null : ($negative ? -$value : $value);
    }

    /** @param list<string> $row */
    private function nonEmptyCount(array $row): int
    {
        return count(array_filter($row, fn (string $c) => trim($c) !== ''));
    }

    private function detectDelimiter(string $content): string
    {
        $sample = implode("\n", array_slice(preg_split('/\r\n|\r|\n/', $content) ?: [], 0, 6));
        $best = ',';
        $bestCount = -1;

        foreach ([';', "\t", ','] as $delimiter) {
            $count = substr_count($sample, $delimiter);

            if ($count > $bestCount) {
                $best = $delimiter;
                $bestCount = $count;
            }
        }

        return $best;
    }

    /**
     * Small RFC 4180 reader (quoted cells, doubled quotes, newlines inside quotes).
     *
     * @return list<list<string>>
     */
    private function readRows(string $content, string $delimiter): array
    {
        $rows = [];
        $row = [];
        $cell = '';
        $quoted = false;
        $length = strlen($content);

        for ($i = 0; $i < $length; $i++) {
            $char = $content[$i];

            if ($quoted) {
                if ($char === '"') {
                    if (($content[$i + 1] ?? '') === '"') {
                        $cell .= '"';
                        $i++;
                    } else {
                        $quoted = false;
                    }
                } else {
                    $cell .= $char;
                }

                continue;
            }

            if ($char === '"' && $cell === '') {
                $quoted = true;
            } elseif ($char === $delimiter) {
                $row[] = $cell;
                $cell = '';
            } elseif ($char === "\n" || $char === "\r") {
                if ($char === "\r" && ($content[$i + 1] ?? '') === "\n") {
                    $i++;
                }

                $row[] = $cell;
                $cell = '';
                $rows[] = $row;
                $row = [];
            } else {
                $cell .= $char;
            }
        }

        if ($cell !== '' || $row !== []) {
            $row[] = $cell;
            $rows[] = $row;
        }

        return array_values(array_filter($rows, fn (array $r) => $this->nonEmptyCount($r) > 0));
    }
}
