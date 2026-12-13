<?php

namespace Tests\Feature\Sets;

use App\Actions\Sets\CreateEquipmentSet;
use App\Domain\Sets\EquipmentSetData;
use App\Domain\Sets\ItemEventType;
use App\Domain\Sets\ItemStatus;
use App\Models\Character;
use App\Models\EquipmentSet;
use App\Models\ItemEvent;
use App\Models\SetItem;
use App\Models\User;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TransferSetItemTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Character $sourceCharacter;

    private Character $targetCharacter;

    private EquipmentSet $source;

    private EquipmentSet $target;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ReferenceDataSeeder::class);
        $this->user = User::factory()->create();
        $this->sourceCharacter = Character::factory()->for($this->user)->create(['name' => 'Source']);
        $this->targetCharacter = Character::factory()->for($this->user)->create([
            'name' => 'Cible',
            'server_id' => $this->sourceCharacter->server_id,
        ]);
        $this->source = $this->makeSet($this->sourceCharacter, 'Stuff source');
        $this->target = $this->makeSet($this->targetCharacter, 'Stuff cible');
    }

    private function makeSet(Character $character, string $name): EquipmentSet
    {
        return app(CreateEquipmentSet::class)->handle($character, new EquipmentSetData($name));
    }

    private function line(EquipmentSet $set, string $slug, int $nth = 0): SetItem
    {
        return $set->items()->whereHas('slot', fn ($q) => $q->where('slug', $slug))
            ->orderBy('position')->get()->values()->get($nth);
    }

    /** Names a placeholder line and sets its status, as the inline edition would. */
    private function own(SetItem $item, ItemStatus $status, array $attributes = []): SetItem
    {
        $item->forceFill(['name' => 'Coiffe', 'purchase_price' => 90000, 'status' => $status, ...$attributes])->save();

        return $item->refresh();
    }

    private function transfer(SetItem $item, int|EquipmentSet $target, ?User $as = null): TestResponse
    {
        return $this->actingAs($as ?? $this->user)->post(route('items.transfer', $item), [
            'target_set_id' => $target instanceof EquipmentSet ? $target->id : $target,
        ]);
    }

    public function test_an_equipped_item_moves_to_the_target_set_and_keeps_its_data(): void
    {
        $item = $this->own($this->line($this->source, 'hat'), ItemStatus::Equipped);
        $position = $item->position;
        $targetEmptyLine = $this->line($this->target, 'hat');

        $this->transfer($item, $this->target)->assertSessionHasNoErrors();

        $item->refresh();
        $this->assertSame($this->target->id, $item->equipment_set_id);
        $this->assertSame(ItemStatus::Bought, $item->status);
        $this->assertSame('Coiffe', $item->name);
        $this->assertSame(90000, $item->purchase_price);

        // The target's empty line was consumed, the source got an empty one back at the same place.
        $this->assertSoftDeleted($targetEmptyLine);
        $this->assertSame(16, $this->target->items()->count());
        $this->assertSame(16, $this->source->items()->count());
        $replacement = $this->line($this->source, 'hat');
        $this->assertNull($replacement->name);
        $this->assertSame(ItemStatus::ToBuy, $replacement->status);
        $this->assertSame($position, $replacement->position);
    }

    public function test_a_transferred_event_records_characters_sets_and_statuses(): void
    {
        $item = $this->own($this->line($this->source, 'hat'), ItemStatus::Equipped);

        $this->transfer($item, $this->target);

        $event = ItemEvent::where('set_item_id', $item->id)->where('type', ItemEventType::Transferred)->firstOrFail();
        $this->assertSame(ItemStatus::Equipped, $event->from_status);
        $this->assertSame(ItemStatus::Bought, $event->to_status);
        $this->assertSame($this->user->id, $event->user_id);
        $this->assertSame(90000, $event->amount);
        $this->assertSame([
            'from_character_id' => $this->sourceCharacter->id,
            'from_character' => 'Source',
            'to_character_id' => $this->targetCharacter->id,
            'to_character' => 'Cible',
            'from_set_id' => $this->source->id,
            'from_set' => 'Stuff source',
            'to_set_id' => $this->target->id,
            'to_set' => 'Stuff cible',
        ], $event->meta);
    }

    public function test_a_bought_item_can_be_transferred_too(): void
    {
        $item = $this->own($this->line($this->source, 'boots'), ItemStatus::Bought);

        $this->transfer($item, $this->target)->assertSessionHasNoErrors();

        $this->assertSame($this->target->id, $item->refresh()->equipment_set_id);
        $this->assertSame(ItemStatus::Bought, $item->status);
        $this->assertSame(1, ItemEvent::where('set_item_id', $item->id)->where('type', ItemEventType::Transferred)->count());
    }

    public function test_an_item_for_sale_is_withdrawn_then_transferred(): void
    {
        $item = $this->own($this->line($this->source, 'hat'), ItemStatus::ForSale, [
            'sale_price' => 120000,
            'listed_at' => now(),
        ]);

        $this->transfer($item, $this->target)->assertSessionHasNoErrors();

        $item->refresh();
        $this->assertSame(ItemStatus::Bought, $item->status);
        $this->assertNull($item->listed_at);
        $this->assertSame(120000, $item->sale_price);

        $types = ItemEvent::where('set_item_id', $item->id)->orderBy('id')->pluck('type')->all();
        $this->assertSame([ItemEventType::Withdrawn, ItemEventType::Transferred], $types);
        $transferred = ItemEvent::where('set_item_id', $item->id)->where('type', ItemEventType::Transferred)->firstOrFail();
        $this->assertSame(ItemStatus::Bought, $transferred->from_status);
    }

    public function test_the_item_history_is_kept_after_a_transfer(): void
    {
        $item = $this->line($this->source, 'hat');
        $this->actingAs($this->user)->patch(route('items.update', $item), ['name' => 'Coiffe', 'status' => 'bought', 'purchase_price' => '90k']);
        $this->transfer($item, $this->target);

        $types = collect($this->actingAs($this->user)->getJson(route('items.history', $item))->assertOk()->json())->pluck('type');

        $this->assertSame('transferred', $types->first());
        $this->assertContains('status_changed', $types);
        $this->assertContains('price_changed', $types);
    }

    public function test_transfer_to_another_set_of_the_same_character_works(): void
    {
        $other = $this->makeSet($this->sourceCharacter, 'Autre stuff');
        $item = $this->own($this->line($this->source, 'cloak'), ItemStatus::Equipped);

        $this->transfer($item, $other)->assertSessionHasNoErrors();

        $item->refresh();
        $this->assertSame($other->id, $item->equipment_set_id);
        $this->assertSame(90000, $item->purchase_price);
    }

    public function test_it_is_refused_on_another_server(): void
    {
        $abroad = $this->makeSet(Character::factory()->for($this->user)->create(), 'Ailleurs');
        $item = $this->own($this->line($this->source, 'hat'), ItemStatus::Bought);

        $this->transfer($item, $abroad)->assertSessionHasErrors('target_set_id');

        $this->assertSame($this->source->id, $item->refresh()->equipment_set_id);
        $this->assertSame(0, ItemEvent::where('set_item_id', $item->id)->count());
    }

    public function test_it_is_refused_into_the_same_set(): void
    {
        $item = $this->own($this->line($this->source, 'hat'), ItemStatus::Bought);

        $this->transfer($item, $this->source)->assertSessionHasErrors('target_set_id');
    }

    public function test_only_bought_equipped_or_for_sale_items_can_be_transferred(): void
    {
        $toBuy = $this->line($this->source, 'hat');
        $sold = $this->own($this->line($this->source, 'cloak'), ItemStatus::Sold, ['sold_at' => now(), 'sale_price' => 5000]);

        $this->transfer($toBuy, $this->target)->assertSessionHasErrors('target_set_id');
        $this->transfer($sold, $this->target)->assertSessionHasErrors('target_set_id');

        $this->assertSame($this->source->id, $toBuy->refresh()->equipment_set_id);
        $this->assertSame($this->source->id, $sold->refresh()->equipment_set_id);
    }

    public function test_another_user_cannot_transfer_my_item_nor_into_my_set(): void
    {
        $item = $this->own($this->line($this->source, 'hat'), ItemStatus::Bought);
        $stranger = User::factory()->create();
        $strangerSet = $this->makeSet(
            Character::factory()->for($stranger)->create(['server_id' => $this->sourceCharacter->server_id]),
            'Etranger',
        );

        $this->transfer($item, $this->target, $stranger)->assertForbidden();
        $this->transfer($item, $strangerSet)->assertForbidden();

        $this->assertSame($this->source->id, $item->refresh()->equipment_set_id);
    }

    public function test_an_unknown_or_deleted_target_is_a_validation_error(): void
    {
        $item = $this->own($this->line($this->source, 'hat'), ItemStatus::Bought);
        $deleted = $this->makeSet($this->targetCharacter, 'Supprimé');
        $deleted->delete();

        $this->transfer($item, 999999)->assertSessionHasErrors('target_set_id');
        $this->transfer($item, $deleted)->assertSessionHasErrors('target_set_id');
        $this->actingAs($this->user)->post(route('items.transfer', $item), [])->assertSessionHasErrors('target_set_id');
    }

    public function test_a_full_slot_refuses_the_transfer_and_changes_nothing(): void
    {
        $item = $this->own($this->line($this->source, 'hat'), ItemStatus::Equipped);
        $this->own($this->line($this->target, 'hat'), ItemStatus::Equipped, ['name' => 'Déjà là']);

        $this->transfer($item, $this->target)->assertSessionHasErrors('slot_id');

        $item->refresh();
        $this->assertSame($this->source->id, $item->equipment_set_id);
        $this->assertSame(ItemStatus::Equipped, $item->status);
        $this->assertSame(0, ItemEvent::where('set_item_id', $item->id)->count());
        $this->assertSame(16, $this->source->items()->count());
        $this->assertSame(16, $this->target->items()->count());
    }

    public function test_a_second_ring_is_refused_when_both_ring_lines_are_named(): void
    {
        $ring = $this->own($this->line($this->source, 'ring'), ItemStatus::Equipped, ['name' => 'Gelano']);
        $this->own($this->line($this->target, 'ring', 0), ItemStatus::Equipped, ['name' => 'Anneau 1']);
        $this->own($this->line($this->target, 'ring', 1), ItemStatus::Bought, ['name' => 'Anneau 2']);

        $this->transfer($ring, $this->target)->assertSessionHasErrors('slot_id');

        $this->assertSame($this->source->id, $ring->refresh()->equipment_set_id);
    }

    public function test_a_ring_takes_the_remaining_empty_ring_line(): void
    {
        $ring = $this->own($this->line($this->source, 'ring'), ItemStatus::Equipped, ['name' => 'Gelano']);
        $this->own($this->line($this->target, 'ring', 0), ItemStatus::Equipped, ['name' => 'Anneau 1']);

        $this->transfer($ring, $this->target)->assertSessionHasNoErrors();

        $this->assertSame($this->target->id, $ring->refresh()->equipment_set_id);
        $this->assertSame(2, $this->target->items()->whereHas('slot', fn ($q) => $q->where('slug', 'ring'))->count());
    }

    public function test_the_set_page_lists_transfer_targets_of_the_same_user_and_server_only(): void
    {
        $sibling = $this->makeSet($this->sourceCharacter, 'Frère');
        $abroad = $this->makeSet(Character::factory()->for($this->user)->create(), 'Ailleurs');
        $stranger = $this->makeSet(
            Character::factory()->create(['server_id' => $this->sourceCharacter->server_id]),
            'Etranger',
        );

        $this->actingAs($this->user)->get(route('sets.show', $this->source))
            ->assertOk()
            ->assertInertia(function (Assert $page) use ($sibling, $abroad, $stranger) {
                $page->component('sets/show')->has('transferTargets', 2);
                $targets = collect($page->toArray()['props']['transferTargets']);

                $this->assertEqualsCanonicalizing([$this->target->id, $sibling->id], $targets->pluck('id')->all());
                $this->assertNotContains($this->source->id, $targets->pluck('id'));
                $this->assertNotContains($abroad->id, $targets->pluck('id'));
                $this->assertNotContains($stranger->id, $targets->pluck('id'));
                $this->assertSame(['Cible', 'Source'], $targets->pluck('characterName')->sort()->values()->all());
            });
    }

    public function test_the_item_moves_from_the_source_page_to_the_target_page(): void
    {
        $item = $this->own($this->line($this->source, 'hat'), ItemStatus::Equipped);
        $this->transfer($item, $this->target);

        $this->actingAs($this->user)->get(route('sets.show', $this->source))->assertInertia(
            fn (Assert $page) => $page->where('items', fn ($items) => ! collect($items)->pluck('id')->contains($item->id)),
        );
        $this->actingAs($this->user)->get(route('sets.show', $this->target))->assertInertia(
            fn (Assert $page) => $page->where('items', fn ($items) => collect($items)->pluck('id')->contains($item->id)),
        );
    }
}
