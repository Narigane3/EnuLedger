<?php

namespace Tests\Feature\Import;

use App\Actions\Import\PreviewStuffImport;
use App\Actions\Sets\CreateEquipmentSet;
use App\Domain\Sets\EquipmentSetData;
use App\Models\EquipmentSet;
use App\Models\User;

class StuffExportTest extends ImportTestCase
{
    private function importFixture(): EquipmentSet
    {
        $this->actingAs($this->user)
            ->post(route('characters.import.store', $this->character), $this->confirmedPayload($this->fixture()));

        return EquipmentSet::firstOrFail();
    }

    public function test_a_set_is_downloaded_as_a_csv_file(): void
    {
        $set = $this->importFixture();

        $response = $this->actingAs($this->user)->get(route('sets.export', $set));

        $response->assertOk();
        $this->assertStringStartsWith('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('stuff-80-'.now()->format('Y-m-d').'.csv', (string) $response->headers->get('Content-Disposition'));

        $content = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringStartsWith("\xEF\xBB\xBF;Stuff 80\r\n", $content);
        $this->assertStringContainsString("Emplacement;Équipements;Prix achat;Prix de revente\r\n", $content);
        $this->assertStringContainsString("Chapeau;Masque de Choudini;90 000 K;\r\n", $content);
        $this->assertStringContainsString("Anneau 2;Gelano;1 295 000 K;\r\n", $content);
        $this->assertStringContainsString("Cape;Cape des Rebelles;79 500 K;79 899 K\r\n", $content);
        $this->assertStringContainsString(";total;2 599 266 K;283 768 K\r\n", $content);
        $this->assertStringContainsString(";Amortissement;-2 315 498 K\r\n", $content);
    }

    public function test_export_then_import_gives_the_same_names_prices_and_totals(): void
    {
        $set = $this->importFixture();
        $content = $this->actingAs($this->user)->get(route('sets.export', $set))->streamedContent();

        $original = app(PreviewStuffImport::class)->handle($this->character, $this->fixture());
        $again = app(PreviewStuffImport::class)->handle($this->character, $content);

        $shape = fn ($preview) => collect($preview->lines)
            ->filter(fn ($l) => $l->name !== null)
            ->map(fn ($l) => [$l->slotSlug, $l->position, $l->name, $l->purchasePrice, $l->salePrice, $l->status->value])
            ->sortBy(fn ($row) => $row[0].$row[1])
            ->values()
            ->all();

        $this->assertSame($shape($original), $shape($again));
        $this->assertSame($original->totals->toArray(), $again->totals->toArray());
        $this->assertSame([], $again->warnings);
    }

    public function test_a_character_export_contains_every_set(): void
    {
        $this->importFixture();
        app(CreateEquipmentSet::class)->handle($this->character, new EquipmentSetData('Stuff 60'));

        $content = $this->actingAs($this->user)->get(route('characters.export', $this->character))->streamedContent();

        $this->assertStringContainsString(';Stuff 60', $content);
        $this->assertStringContainsString("\r\n\r\n;Stuff 80\r\n", $content);
        $this->assertSame(2, substr_count($content, ';Amortissement;'));
    }

    public function test_items_only_for_sale_do_not_export_their_theoretical_price(): void
    {
        $set = app(CreateEquipmentSet::class)->handle($this->character, new EquipmentSetData('En vente'));
        $item = $set->items()->whereHas('slot', fn ($q) => $q->where('slug', 'hat'))->firstOrFail();
        $item->update(['name' => 'Coiffe', 'status' => 'for_sale', 'purchase_price' => 1000, 'sale_price' => 2000]);

        $content = $this->actingAs($this->user)->get(route('sets.export', $set))->streamedContent();

        $this->assertStringContainsString("Chapeau;Coiffe;1 000 K;\r\n", $content);
    }

    public function test_only_the_owner_can_export(): void
    {
        $set = $this->importFixture();
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get(route('sets.export', $set))->assertForbidden();
        $this->actingAs($intruder)->get(route('characters.export', $this->character))->assertForbidden();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $set = app(CreateEquipmentSet::class)->handle($this->character, new EquipmentSetData('X'));

        $this->get(route('sets.export', $set))->assertRedirect(route('login'));
        $this->get(route('characters.export', $this->character))->assertRedirect(route('login'));
    }
}
