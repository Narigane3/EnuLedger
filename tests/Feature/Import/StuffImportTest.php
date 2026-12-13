<?php

namespace Tests\Feature\Import;

use App\Actions\Economy\ComputeSetLedger;
use App\Actions\Sets\CreateEquipmentSet;
use App\Domain\Sets\EquipmentSetData;
use App\Domain\Sets\ItemEventType;
use App\Domain\Sets\ItemStatus;
use App\Models\CatalogItem;
use App\Models\EquipmentSet;
use App\Models\ItemEvent;
use App\Models\Slot;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;

class StuffImportTest extends ImportTestCase
{
    private function upload(string $content, string $name = 'stuff.csv'): array
    {
        return ['file' => UploadedFile::fake()->createWithContent($name, $content)];
    }

    public function test_the_upload_page_is_shown_to_the_owner(): void
    {
        $this->actingAs($this->user)->get(route('characters.import.create', $this->character))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('characters/import')
                ->where('character.id', $this->character->id));
    }

    public function test_preview_reads_the_real_sheet_without_saving_anything(): void
    {
        $this->actingAs($this->user)
            ->post(route('characters.import.preview', $this->character), $this->upload($this->fixture()))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('characters/import-preview')
                ->where('setName', 'Prix Stuf 80')
                ->has('lines', 16)
                ->where('totals', ['invested' => 2_599_266, 'resale' => 283_768, 'netCost' => 2_315_498])
                ->where('sheetTotals', ['invested' => 2_599_266, 'resale' => 283_768, 'amortization' => -2_315_498])
                ->where('warnings', [])
                ->has('statuses', 5)
                ->where('lines.2.sourceLabel', 'Amullet')
                ->where('lines.2.slotSlug', 'amulet')
                ->where('lines.2.slotName', 'Amulette')
                ->where('lines.2.status', 'bought')
                ->where('lines.1.status', 'sold')
                ->where('lines.1.salePrice', 79_899)
                ->where('lines.0.key', '0')
                ->where('lines.0.catalogItemId', null));

        $this->assertSame(0, EquipmentSet::count());
    }

    public function test_preview_accepts_pasted_text_and_windows_1252_files(): void
    {
        $this->actingAs($this->user)
            ->post(route('characters.import.preview', $this->character), ['text' => $this->fixture()])
            ->assertInertia(fn (Assert $page) => $page->has('lines', 16));

        $cp1252 = mb_convert_encoding($this->fixture(), 'Windows-1252', 'UTF-8');

        $this->actingAs($this->user)
            ->post(route('characters.import.preview', $this->character), $this->upload($cp1252))
            ->assertInertia(fn (Assert $page) => $page
                ->where('lines.2.name', 'Le Flan des Étoiles')
                ->where('lines.9.name', 'Dragodinde Orchidée'));
    }

    public function test_preview_is_cross_checked_with_the_sheet_totals(): void
    {
        $tampered = str_replace('2 599 266 K', '2 000 000 K', $this->fixture());

        $this->actingAs($this->user)
            ->post(route('characters.import.preview', $this->character), $this->upload($tampered))
            ->assertInertia(fn (Assert $page) => $page->has('warnings', 1));
    }

    public function test_store_reproduces_the_spreadsheet_totals(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('characters.import.store', $this->character), $this->confirmedPayload($this->fixture()));

        $set = EquipmentSet::firstOrFail();
        $response->assertRedirect(route('sets.show', $set));

        $ledger = app(ComputeSetLedger::class)->handle($set);
        $this->assertSame(2_599_266, $ledger->invested);
        $this->assertSame(283_768, $ledger->realizedResale);
        $this->assertSame(2_315_498, $ledger->netCost());
        $this->assertSame(0, $ledger->taxesPaid);
    }

    public function test_store_fills_the_places_without_adding_lines(): void
    {
        $this->actingAs($this->user)
            ->post(route('characters.import.store', $this->character), $this->confirmedPayload($this->fixture()));

        $set = EquipmentSet::firstOrFail();
        $this->assertSame(16, $set->items()->count());

        $ring2 = $set->items()->whereHas('slot', fn ($q) => $q->where('slug', 'ring'))->where('position', 2)->firstOrFail();
        $this->assertSame('Gelano', $ring2->name);
        $this->assertSame(1_295_000, $ring2->purchase_price);
        $this->assertSame(ItemStatus::Bought, $ring2->status);

        $cloak = $set->items()->whereHas('slot', fn ($q) => $q->where('slug', 'cloak'))->firstOrFail();
        $this->assertSame(ItemStatus::Sold, $cloak->status);
        $this->assertSame(79_899, $cloak->sale_price);
        $this->assertSame(0, $cloak->tax_paid);
        $this->assertNotNull($cloak->sold_at);

        $dofus6 = $set->items()->whereHas('slot', fn ($q) => $q->where('slug', 'dofus'))->where('position', 6)->firstOrFail();
        $this->assertNull($dofus6->name);
        $this->assertSame(ItemStatus::ToBuy, $dofus6->status);
    }

    public function test_store_writes_one_history_event_per_imported_line(): void
    {
        $this->actingAs($this->user)
            ->post(route('characters.import.store', $this->character), $this->confirmedPayload($this->fixture()));

        $events = ItemEvent::where('type', ItemEventType::Created->value)->get();
        $this->assertCount(15, $events);
        $this->assertTrue($events->every(fn (ItemEvent $e) => $e->meta['imported'] === true && $e->user_id === $this->user->id));
        $this->assertContains('Amullet', $events->pluck('meta.source')->all());
    }

    public function test_store_rejects_a_set_name_already_used_by_the_character(): void
    {
        app(CreateEquipmentSet::class)->handle($this->character, new EquipmentSetData('Stuff 80'));

        $this->actingAs($this->user)
            ->post(route('characters.import.store', $this->character), $this->confirmedPayload($this->fixture(), 'stuff 80'))
            ->assertSessionHasErrors('set_name');

        $this->assertSame(1, EquipmentSet::count());
    }

    public function test_store_rejects_a_place_that_does_not_exist_and_creates_nothing(): void
    {
        $payload = $this->confirmedPayload($this->fixture());
        $payload['lines'][] = ['slot_slug' => 'ring', 'position' => 3, 'name' => 'Troisième anneau', 'purchase_price' => 1000, 'sale_price' => null, 'status' => 'bought'];

        $this->actingAs($this->user)
            ->post(route('characters.import.store', $this->character), $payload)
            ->assertSessionHasErrors('lines');

        $this->assertSame(0, EquipmentSet::count());
    }

    public function test_store_rejects_two_lines_on_the_same_place(): void
    {
        $payload = ['set_name' => 'Doublon', 'lines' => [
            ['slot_slug' => 'hat', 'position' => 1, 'name' => 'A', 'purchase_price' => 1, 'sale_price' => null, 'status' => 'bought'],
            ['slot_slug' => 'hat', 'position' => 1, 'name' => 'B', 'purchase_price' => 2, 'sale_price' => null, 'status' => 'bought'],
        ]];

        $this->actingAs($this->user)->post(route('characters.import.store', $this->character), $payload)
            ->assertSessionHasErrors('lines');
        $this->assertSame(0, EquipmentSet::count());
    }

    public function test_a_sold_or_for_sale_line_needs_a_sale_price(): void
    {
        $payload = ['set_name' => 'Sans prix', 'lines' => [
            ['slot_slug' => 'hat', 'position' => 1, 'name' => 'A', 'purchase_price' => 100, 'sale_price' => null, 'status' => 'sold'],
        ]];

        $this->actingAs($this->user)->post(route('characters.import.store', $this->character), $payload)
            ->assertSessionHasErrors('lines');
    }

    public function test_store_validates_the_body(): void
    {
        $this->actingAs($this->user)
            ->post(route('characters.import.store', $this->character), [
                'set_name' => '',
                'lines' => [['slot_slug' => 'nope', 'position' => 9, 'status' => 'flying', 'catalog_item_id' => 999999]],
            ])
            ->assertSessionHasErrors(['set_name', 'lines.0.slot_slug', 'lines.0.position', 'lines.0.status', 'lines.0.catalog_item_id']);
    }

    public function test_prices_may_be_typed_like_in_the_ui(): void
    {
        $payload = ['set_name' => 'Prix saisis', 'lines' => [
            ['slot_slug' => 'hat', 'position' => 1, 'name' => 'A', 'purchase_price' => '90k', 'sale_price' => '', 'status' => 'bought'],
        ]];

        $this->actingAs($this->user)->post(route('characters.import.store', $this->character), $payload)
            ->assertSessionHasNoErrors();

        $this->assertSame(90_000, EquipmentSet::firstOrFail()->items()->whereNotNull('name')->firstOrFail()->purchase_price);
    }

    public function test_only_the_owner_can_import(): void
    {
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get(route('characters.import.create', $this->character))->assertForbidden();
        $this->actingAs($intruder)->post(route('characters.import.preview', $this->character), ['text' => $this->fixture()])->assertForbidden();
        $this->actingAs($intruder)->post(route('characters.import.store', $this->character), $this->confirmedPayload($this->fixture()))->assertForbidden();
        $this->assertSame(0, EquipmentSet::count());
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('characters.import.create', $this->character))->assertRedirect(route('login'));
    }

    public function test_preview_input_is_validated(): void
    {
        $this->actingAs($this->user)->post(route('characters.import.preview', $this->character), [])
            ->assertSessionHasErrors(['file', 'text']);

        $tooBig = UploadedFile::fake()->createWithContent('big.csv', str_repeat('a', 1025 * 1024));
        $this->actingAs($this->user)->post(route('characters.import.preview', $this->character), ['file' => $tooBig])
            ->assertSessionHasErrors('file');

        $wrongType = UploadedFile::fake()->create('stuff.pdf', 10, 'application/pdf');
        $this->actingAs($this->user)->post(route('characters.import.preview', $this->character), ['file' => $wrongType])
            ->assertSessionHasErrors('file');
    }

    public function test_a_line_is_linked_to_the_catalogue_only_on_a_single_exact_match_in_the_right_slot(): void
    {
        $hat = Slot::where('slug', 'hat')->firstOrFail();
        $cloak = Slot::where('slug', 'cloak')->firstOrFail();

        // "Masque de Choudini" (hat line): one active hat with that name -> linked.
        $match = CatalogItem::factory()->create(['name' => 'Masque de Choudini', 'search_name' => 'masque de choudini', 'slot_id' => $hat->id]);
        // "Cape des Rebelles" exists twice -> ambiguous, not linked.
        CatalogItem::factory()->count(2)->create(['name' => 'Cape des Rebelles', 'search_name' => 'cape des rebelles', 'slot_id' => $cloak->id]);
        // "Le Flan des Étoiles" is in the catalogue but not as an amulet -> not linked.
        CatalogItem::factory()->create(['name' => 'Le Flan des Étoiles', 'search_name' => 'le flan des etoiles', 'slot_id' => $hat->id]);
        // Inactive items never match.
        CatalogItem::factory()->create(['name' => 'Alliance Feudala', 'search_name' => 'alliance feudala', 'slot_id' => Slot::where('slug', 'ring')->value('id'), 'is_active' => false]);

        $this->actingAs($this->user)
            ->post(route('characters.import.preview', $this->character), $this->upload($this->fixture()))
            ->assertInertia(fn (Assert $page) => $page
                ->where('lines.0.catalogItemId', $match->id)
                ->where('lines.0.catalogMatch', 'Masque de Choudini')
                ->where('lines.1.catalogItemId', null)
                ->has('lines.1.warnings', 1)
                ->where('lines.2.catalogItemId', null)
                ->where('lines.3.catalogItemId', null));

        $payload = $this->confirmedPayload($this->fixture());
        $this->actingAs($this->user)->post(route('characters.import.store', $this->character), $payload);
        $this->assertSame($match->id, EquipmentSet::firstOrFail()->items()->where('name', 'Masque de Choudini')->firstOrFail()->catalog_item_id);
    }
}
