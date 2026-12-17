<?php

namespace Tests\Feature\Sets;

use App\Actions\Sets\AddGameSetToSet;
use App\Actions\Sets\CreateEquipmentSet;
use App\Actions\Sets\DuplicateEquipmentSet;
use App\Domain\Sets\EquipmentSetData;
use App\Domain\Sets\ItemEventType;
use App\Domain\Sets\ItemStatus;
use App\Models\CatalogItem;
use App\Models\Character;
use App\Models\EquipmentSet;
use App\Models\GameSet;
use App\Models\ItemEvent;
use App\Models\SetItem;
use App\Models\Slot;
use App\Models\User;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CatalogToSetTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private EquipmentSet $set;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ReferenceDataSeeder::class);
        $this->user = User::factory()->create();
        $this->set = app(CreateEquipmentSet::class)->handle(
            Character::factory()->for($this->user)->create(),
            new EquipmentSetData('Stuff 80'),
        );
    }

    /** @param array<string, mixed> $attributes */
    private function catalogItem(string $slug = 'hat', array $attributes = []): CatalogItem
    {
        return CatalogItem::factory()->create([
            'slot_id' => Slot::where('slug', $slug)->value('id'),
            ...$attributes,
        ]);
    }

    private function add(CatalogItem $item, ?EquipmentSet $set = null, ?User $as = null)
    {
        return $this->actingAs($as ?? $this->user)
            ->post(route('sets.catalog-items.store', $set ?? $this->set), ['catalog_item_id' => $item->id]);
    }

    public function test_adding_fills_the_empty_placeholder_line_of_the_slot(): void
    {
        $hat = $this->catalogItem('hat', ['name' => 'Chapeau du Bouftou']);

        $this->add($hat)->assertSessionHasNoErrors();

        $this->assertSame(16, $this->set->items()->count());
        $line = $this->set->items()->where('catalog_item_id', $hat->id)->firstOrFail();
        $this->assertSame('Chapeau du Bouftou', $line->name);
        $this->assertSame(ItemStatus::ToBuy, $line->status);
        $this->assertSame($hat->slot_id, $line->slot_id);
    }

    public function test_adding_records_a_created_event_with_the_catalogue_reference(): void
    {
        $hat = $this->catalogItem('hat', ['name' => 'Chapeau du Bouftou']);

        $this->add($hat);

        $line = $this->set->items()->where('catalog_item_id', $hat->id)->firstOrFail();
        $event = ItemEvent::where('set_item_id', $line->id)->firstOrFail();
        $this->assertSame(ItemEventType::Created, $event->type);
        $this->assertSame(ItemStatus::ToBuy, $event->to_status);
        $this->assertSame($this->user->id, $event->user_id);
        $this->assertSame(['catalog_item_id' => $hat->id, 'name' => 'Chapeau du Bouftou'], $event->meta);
    }

    public function test_two_rings_fill_both_lines_and_a_third_is_refused(): void
    {
        $this->add($this->catalogItem('ring'))->assertSessionHasNoErrors();
        $this->add($this->catalogItem('ring'))->assertSessionHasNoErrors();

        $third = $this->catalogItem('ring');
        $this->add($third)->assertSessionHasErrors('slot_id');

        $this->assertSame(16, $this->set->items()->count());
        $this->assertSame(2, $this->set->items()->whereNotNull('catalog_item_id')->count());
        $this->assertFalse($this->set->items()->where('catalog_item_id', $third->id)->exists());
    }

    public function test_a_new_line_is_created_when_the_slot_has_room_but_no_empty_line(): void
    {
        $rings = $this->set->items()->where('slot_id', Slot::where('slug', 'ring')->value('id'))->orderBy('position')->get();
        $rings[0]->delete();
        $rings[1]->update(['name' => 'Anneau saisi à la main']);
        $this->assertSame(15, $this->set->items()->count());

        $ring = $this->catalogItem('ring');
        $this->add($ring)->assertSessionHasNoErrors();

        $this->assertSame(16, $this->set->items()->count());
        $this->assertTrue($this->set->items()->where('catalog_item_id', $ring->id)->exists());
    }

    public function test_the_searched_line_is_filled_even_when_it_is_not_fully_empty(): void
    {
        $line = $this->set->items()->where('slot_id', Slot::where('slug', 'cloak')->value('id'))->firstOrFail();
        $line->update(['estimated_price' => 5000]);
        $cloak = $this->catalogItem('cloak', ['name' => 'Cape Bouftou']);

        $this->actingAs($this->user)
            ->post(route('sets.catalog-items.store', $this->set), ['catalog_item_id' => $cloak->id, 'set_item_id' => $line->id])
            ->assertSessionHasNoErrors();

        $line->refresh();
        $this->assertSame($cloak->id, $line->catalog_item_id);
        $this->assertSame('Cape Bouftou', $line->name);
        $this->assertSame(5000, $line->estimated_price);
        $this->assertSame(16, $this->set->items()->count());
    }

    public function test_the_same_catalogue_item_cannot_be_added_twice(): void
    {
        $ring = $this->catalogItem('ring');
        $this->add($ring)->assertSessionHasNoErrors();

        $this->add($ring)->assertSessionHasErrors('catalog_item_id');

        $this->assertSame(1, $this->set->items()->where('catalog_item_id', $ring->id)->count());
    }

    public function test_an_item_without_slot_or_inactive_is_refused(): void
    {
        $noSlot = CatalogItem::factory()->create(['slot_id' => null]);
        $inactive = $this->catalogItem('hat', ['is_active' => false]);

        $this->add($noSlot)->assertSessionHasErrors('catalog_item_id');
        $this->add($inactive)->assertSessionHasErrors('catalog_item_id');

        $this->assertSame(0, $this->set->items()->whereNotNull('catalog_item_id')->count());
        $this->assertSame(0, ItemEvent::count());
    }

    public function test_a_full_slot_is_refused_and_nothing_changes(): void
    {
        $this->add($this->catalogItem('hat'))->assertSessionHasNoErrors();
        $events = ItemEvent::count();

        $this->add($this->catalogItem('hat'))->assertSessionHasErrors('slot_id');

        $this->assertSame(16, $this->set->items()->count());
        $this->assertSame(1, $this->set->items()->whereNotNull('catalog_item_id')->count());
        $this->assertSame($events, ItemEvent::count());
    }

    public function test_an_unknown_catalogue_item_is_a_validation_error(): void
    {
        $this->actingAs($this->user)
            ->post(route('sets.catalog-items.store', $this->set), ['catalog_item_id' => 999999])
            ->assertSessionHasErrors('catalog_item_id');
    }

    public function test_another_user_cannot_add_to_my_set(): void
    {
        $this->add($this->catalogItem(), as: User::factory()->create())->assertForbidden();

        $this->assertSame(0, $this->set->items()->whereNotNull('catalog_item_id')->count());
    }

    public function test_a_line_keeps_its_name_when_the_catalogue_entry_is_renamed_or_deleted(): void
    {
        $hat = $this->catalogItem('hat', ['name' => 'Chapeau du Bouftou']);
        $this->add($hat);
        $line = $this->set->items()->where('catalog_item_id', $hat->id)->firstOrFail();

        $hat->update(['name' => 'Chapeau renommé']);
        $this->assertSame('Chapeau du Bouftou', $line->fresh()->name);

        $hat->delete();
        $line->refresh();
        $this->assertNull($line->catalog_item_id);
        $this->assertSame('Chapeau du Bouftou', $line->name);
    }

    public function test_duplicating_a_set_keeps_the_catalogue_link(): void
    {
        $hat = $this->catalogItem('hat');
        $this->add($hat);

        $copy = app(DuplicateEquipmentSet::class)->handle($this->set);

        $this->assertSame(16, $copy->items()->count());
        $this->assertSame([$hat->id], $copy->items()->whereNotNull('catalog_item_id')->pluck('catalog_item_id')->all());
    }

    public function test_set_page_exposes_catalogue_fields_on_items(): void
    {
        $hat = $this->catalogItem('hat', ['level' => 80]);
        $this->add($hat);

        $this->actingAs($this->user)->get(route('sets.show', $this->set))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('sets/show')
                ->where('items.0.catalogItemId', $hat->id)
                ->where('items.0.catalogLevel', 80)
                ->where('items.0.imageUrl', route('catalog.image', $hat->id))
                ->where('items.1.catalogItemId', null)
                ->where('items.1.imageUrl', null));
    }

    public function test_set_page_query_count_does_not_grow_with_linked_items(): void
    {
        $queries = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($this->user)->get(route('sets.show', $this->set))->assertOk();
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        $this->add($this->catalogItem('hat'))->assertSessionHasNoErrors();
        $withOneLink = $queries();

        foreach (['cloak', 'amulet', 'ring', 'ring', 'belt', 'boots', 'weapon', 'shield', 'pet-mount'] as $slug) {
            $this->add($this->catalogItem($slug))->assertSessionHasNoErrors();
        }
        $this->assertSame(10, $this->set->items()->whereNotNull('catalog_item_id')->count());

        $this->assertSame($withOneLink, $queries());
    }

    /** @return array{0: GameSet, 1: list<CatalogItem>} */
    private function gameSet(): array
    {
        $gameSet = GameSet::create([
            'ankama_id' => 1, 'name' => 'Panoplie du Bouftou', 'search_name' => 'panoplie du bouftou',
            'level' => 20, 'items_count' => 4,
        ]);

        $pieces = [
            $this->catalogItem('hat', ['game_set_id' => $gameSet->id, 'name' => 'Coiffe']),
            $this->catalogItem('cloak', ['game_set_id' => $gameSet->id, 'name' => 'Cape']),
            $this->catalogItem('amulet', ['game_set_id' => $gameSet->id, 'name' => 'Amulette']),
            CatalogItem::factory()->create(['game_set_id' => $gameSet->id, 'slot_id' => null, 'name' => 'Sans emplacement']),
        ];

        return [$gameSet, $pieces];
    }

    public function test_adding_a_game_set_adds_every_piece_that_can_be_added(): void
    {
        [$gameSet, $pieces] = $this->gameSet();

        $this->actingAs($this->user)
            ->post(route('sets.game-sets.store', $this->set), ['game_set_id' => $gameSet->id])
            ->assertSessionHasNoErrors();

        $linked = $this->set->items()->whereNotNull('catalog_item_id')->pluck('catalog_item_id')->all();
        $this->assertEqualsCanonicalizing([$pieces[0]->id, $pieces[1]->id, $pieces[2]->id], $linked);
        $this->assertSame(16, $this->set->items()->count());
    }

    public function test_a_game_set_skips_pieces_already_in_the_set_or_with_a_full_slot(): void
    {
        [$gameSet, $pieces] = $this->gameSet();
        $this->add($pieces[0]);
        $this->add($this->catalogItem('cloak', ['name' => 'Autre cape']));

        $result = app(AddGameSetToSet::class)->handle($this->set, $gameSet, $this->user);

        $this->assertSame(['Amulette'], $result['added']);
        $skipped = collect($result['skipped'])->keyBy('name');
        $this->assertEqualsCanonicalizing(['Coiffe', 'Cape', 'Sans emplacement'], $skipped->keys()->all());
        $this->assertStringContainsString('already', $skipped['Coiffe']['reason']);
        $this->assertStringContainsString('full', $skipped['Cape']['reason']);
    }

    public function test_a_game_set_with_nothing_addable_fails(): void
    {
        $gameSet = GameSet::create([
            'ankama_id' => 2, 'name' => 'Vide', 'search_name' => 'vide', 'level' => 1, 'items_count' => 0,
        ]);

        $this->actingAs($this->user)
            ->post(route('sets.game-sets.store', $this->set), ['game_set_id' => $gameSet->id])
            ->assertSessionHasErrors('game_set_id');

        $this->assertSame(0, ItemEvent::count());
    }

    public function test_another_user_cannot_add_a_game_set_to_my_set(): void
    {
        [$gameSet] = $this->gameSet();

        $this->actingAs(User::factory()->create())
            ->post(route('sets.game-sets.store', $this->set), ['game_set_id' => $gameSet->id])
            ->assertForbidden();

        $this->assertSame(0, SetItem::whereNotNull('catalog_item_id')->count());
    }
}
