<?php

namespace Tests\Unit\Import;

use App\Domain\Import\ExportLine;
use App\Domain\Import\SetCsvExporter;
use App\Domain\Import\SpreadsheetStuffParser;
use Tests\TestCase;

class SetCsvExporterTest extends TestCase
{
    public function test_layout_encoding_and_totals(): void
    {
        $csv = (new SetCsvExporter)->export([[
            'title' => 'Stuff 80',
            'lines' => [
                new ExportLine('hat', 1, 'Coiffe', 90_000, null),
                new ExportLine('ring', 1, 'Bague', 192_000, null),
                new ExportLine('ring', 2, 'Gelano', 1_295_000, 114_899),
                new ExportLine('dofus', 3, 'Dofus; "spécial"', 45_000, 30_972),
                new ExportLine('dofus', 4, null, null, null),
            ],
        ]]);

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("\r\n", $csv);
        $lines = explode("\r\n", substr($csv, 3));

        $this->assertSame(';Stuff 80', $lines[0]);
        $this->assertSame('Emplacement;Équipements;Prix achat;Prix de revente', $lines[1]);
        $this->assertSame('Chapeau;Coiffe;90 000 K;', $lines[2]);
        $this->assertSame('Anneau;Bague;192 000 K;', $lines[3]);
        $this->assertSame('Anneau 2;Gelano;1 295 000 K;114 899 K', $lines[4]);
        $this->assertSame('Dofus 3;"Dofus; ""spécial""";45 000 K;30 972 K', $lines[5]);
        $this->assertSame('Dofus 4;;;', $lines[6]);
        $this->assertSame(';total;1 622 000 K;145 871 K', $lines[7]);
        $this->assertSame(';Amortissement;-1 476 129 K', $lines[8]);
    }

    public function test_several_sheets_are_separated_by_a_blank_line_and_round_trip_through_the_parser(): void
    {
        $exporter = new SetCsvExporter;
        $csv = $exporter->export([
            ['title' => 'Premier', 'lines' => [new ExportLine('cape', 1, 'Cape A', 5_000, null)]],
            ['title' => 'Second', 'lines' => [new ExportLine('boots', 1, 'Bottes B', 7_000, 9_000)]],
        ]);

        $this->assertStringContainsString("\r\n\r\n;Second", $csv);

        $first = (new SpreadsheetStuffParser)->parse($csv);
        $this->assertSame('Premier', $first->title);
        $this->assertSame('cloak', $first->lines[0]->slotSlug);
        $this->assertSame(5_000, $first->lines[0]->purchasePrice);
        $this->assertSame(-5_000, $first->sheetTotals->amortization);
    }
}
