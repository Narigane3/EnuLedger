<?php

namespace Tests\Unit\Import;

use App\Domain\Import\ImportedLine;
use App\Domain\Import\ParsedSheet;
use App\Domain\Import\SpreadsheetStuffParser;
use App\Domain\Sets\ItemStatus;
use Tests\TestCase;

class SpreadsheetStuffParserTest extends TestCase
{
    private function parse(string $content): ParsedSheet
    {
        return (new SpreadsheetStuffParser)->parse($content);
    }

    private function fixture(): string
    {
        return (string) file_get_contents(base_path('tests/Fixtures/import/dofus-stuf.csv'));
    }

    public function test_the_real_sheet_is_read_line_by_line(): void
    {
        $sheet = $this->parse($this->fixture());

        $this->assertSame('Prix Stuf 80', $sheet->title);
        $this->assertCount(16, $sheet->lines);
        $this->assertSame([], $sheet->warnings);

        $byLabel = collect($sheet->lines)->keyBy('sourceLabel');
        $this->assertSame(['hat', 1, 'Masque de Choudini', 90_000, null], $this->summary($byLabel['Chapeau']));
        $this->assertSame(['cloak', 1, 'Cape des Rebelles', 79_500, 79_899], $this->summary($byLabel['cape']));
        $this->assertSame(['amulet', 1, 'Le Flan des Étoiles', 80_000, null], $this->summary($byLabel['Amullet']));
        $this->assertSame(['ring', 2, 'Gelano', 1_295_000, null], $this->summary($byLabel['Anneau 2']));
        $this->assertSame(['weapon', 1, 'Le Kikoularc', 99_999, 114_899], $this->summary($byLabel['Armes']));
        $this->assertSame(['pet-mount', 1, 'Dragodinde Orchidée', 309_999, null], $this->summary($byLabel['Famillier']));
        $this->assertSame(['dofus', 3, 'Astucieux mineur', 45_000, 30_972], $this->summary($byLabel['Dofus 3']));
    }

    public function test_zero_prices_are_unset_and_the_empty_dofus_line_is_a_placeholder(): void
    {
        $lines = collect($this->parse($this->fixture())->lines)->keyBy('sourceLabel');

        $this->assertNull($lines['Dofus 1']->purchasePrice);
        $this->assertNull($lines['Dofus 1']->salePrice);
        $this->assertSame(ItemStatus::ToBuy, $lines['Dofus 1']->proposedStatus());
        $this->assertTrue($lines['Dofus 6']->isEmpty());
    }

    public function test_statuses_are_proposed_from_the_prices(): void
    {
        $lines = collect($this->parse($this->fixture())->lines)->keyBy('sourceLabel');

        $this->assertSame(ItemStatus::Sold, $lines['cape']->proposedStatus());
        $this->assertSame(ItemStatus::Bought, $lines['Chapeau']->proposedStatus());
    }

    public function test_sheet_totals_are_kept_for_the_cross_check(): void
    {
        $totals = $this->parse($this->fixture())->sheetTotals;

        $this->assertSame(2_599_266, $totals->invested);
        $this->assertSame(283_768, $totals->resale);
        $this->assertSame(-2_315_498, $totals->amortization);
    }

    public function test_semicolon_delimiter_bom_crlf_and_quotes(): void
    {
        $csv = "\xEF\xBB\xBF;Mon stuff\r\nEmplacement;Équipements;Prix achat;Prix de revente\r\nChapeau;\"Coiffe; \"\"rare\"\"\";90 000 K;\r\nAnneau;Bague;10k;\r\n";

        $sheet = $this->parse($csv);

        $this->assertSame('Mon stuff', $sheet->title);
        $this->assertCount(2, $sheet->lines);
        $this->assertSame('Coiffe; "rare"', $sheet->lines[0]->name);
        $this->assertSame(90_000, $sheet->lines[0]->purchasePrice);
        $this->assertSame(10_000, $sheet->lines[1]->purchasePrice);
    }

    public function test_tab_delimiter_is_detected(): void
    {
        $sheet = $this->parse("Emplacement\tÉquipements\tPrix achat\tPrix de revente\nCape\tMa cape\t5 000 K\t\n");

        $this->assertSame('Ma cape', $sheet->lines[0]->name);
        $this->assertSame(5_000, $sheet->lines[0]->purchasePrice);
    }

    public function test_a_missing_header_is_assumed_with_a_warning(): void
    {
        $sheet = $this->parse("Chapeau,Coiffe,1 000 K,\nCape,Cape,2 000 K,\n");

        $this->assertCount(2, $sheet->lines);
        $this->assertNotEmpty($sheet->warnings);
        $this->assertSame(self::title(), $sheet->title);
    }

    public function test_unknown_places_and_unreadable_prices_are_flagged(): void
    {
        $sheet = $this->parse("Emplacement,Équipements,Prix achat,Prix de revente\nTruc,Machin,abc,\n");

        $this->assertNull($sheet->lines[0]->slotSlug);
        $this->assertCount(2, $sheet->lines[0]->warnings);
    }

    public function test_positions_are_resolved_and_overflow_is_flagged(): void
    {
        $sheet = $this->parse("Emplacement,Équipements,Prix achat,Prix de revente\nAnneau,A,1 000 K,\nAnneau,B,1 000 K,\nAnneau,C,1 000 K,\nAnneau 2,D,1 000 K,\n");

        $this->assertSame([1, 2, 3, 4], array_map(fn (ImportedLine $l) => $l->position, $sheet->lines));
        $this->assertSame([], $sheet->lines[0]->warnings);
        $this->assertSame([], $sheet->lines[1]->warnings);
        $this->assertNotEmpty($sheet->lines[2]->warnings);
        $this->assertNotEmpty($sheet->lines[3]->warnings);
    }

    public function test_an_empty_file_gives_a_warning(): void
    {
        $sheet = $this->parse('');

        $this->assertSame([], $sheet->lines);
        $this->assertNotEmpty($sheet->warnings);
    }

    /** @return array{string|null, int, string|null, int|null, int|null} */
    private function summary(ImportedLine $line): array
    {
        return [$line->slotSlug, $line->position, $line->name, $line->purchasePrice, $line->salePrice];
    }

    private static function title(): string
    {
        return SpreadsheetStuffParser::DEFAULT_TITLE;
    }
}
