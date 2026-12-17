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
use App\Models\Slot;
use App\Models\User;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SetItemTest extends TestCase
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

    private function item(string $slug = 'hat'): SetItem
    {
        return $this->set->items()->whereHas('slot', fn ($q) => $q->where('slug', $slug))->orderBy('position')->firstOrFail();
    }

    /** @param array<string, mixed> $data */
    private function edit(SetItem $item, array $data): TestResponse
    {
        return $this->actingAs($this->user)->patch(route('items.update', $item), $data);
    }

    private function slotId(string $slug): int
    {
        return Slot::where('slug', $slug)->value('id');
    }

    public function test_adding_a_line_respects_slot_capacity(): void
    {
        $this->actingAs($this->user)->post(route('sets.items.store', $this->set), ['slot_id' => $this->slotId('ring')])
            ->assertSessionHasErrors('slot_id');
        $this->assertSame(2, $this->set->items()->where('slot_id', $this->slotId('ring'))->count());

        $this->actingAs($this->user)->post(route('sets.items.store', $this->set), ['slot_id' => $this->slotId('dofus')])
            ->assertSessionHasErrors('slot_id');
    }

    public function test_a_freed_place_can_be_filled_again(): void
    {
        $this->actingAs($this->user)->delete(route('items.destroy', $this->item('pet-mount')));

        $this->actingAs($this->user)->post(route('sets.items.store', $this->set), ['slot_id' => $this->slotId('pet-mount')])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $this->set->items()->where('slot_id', $this->slotId('pet-mount'))->count());
    }

    public function test_adding_a_line_validates_the_slot(): void
    {
        $this->actingAs($this->user)->post(route('sets.items.store', $this->set), ['slot_id' => 9999])
            ->assertSessionHasErrors('slot_id');
        $this->actingAs($this->user)->post(route('sets.items.store', $this->set), [])
            ->assertSessionHasErrors('slot_id');
    }

    public function test_inline_update_accepts_price_strings(): void
    {
        $item = $this->item();

        $this->edit($item, ['name' => 'Masque de Choudini', 'purchase_price' => '90k', 'estimated_price' => '1 295 000 K'])
            ->assertSessionHasNoErrors();

        $item->refresh();
        $this->assertSame('Masque de Choudini', $item->name);
        $this->assertSame(90000, $item->purchase_price);
        $this->assertSame(1295000, $item->estimated_price);
    }

    public function test_partial_update_leaves_other_fields_untouched(): void
    {
        $item = $this->item();
        $item->update(['name' => 'Cape', 'purchase_price' => 5000]);

        $this->edit($item, ['notes' => 'bof'])->assertSessionHasNoErrors();

        $item->refresh();
        $this->assertSame('Cape', $item->name);
        $this->assertSame(5000, $item->purchase_price);
        $this->assertSame('bof', $item->notes);
    }

    public function test_a_price_can_be_cleared_and_invalid_prices_are_refused(): void
    {
        $item = $this->item();
        $item->update(['purchase_price' => 5000]);

        $this->edit($item, ['purchase_price' => ''])->assertSessionHasNoErrors();
        $this->assertNull($item->fresh()->purchase_price);

        $this->edit($item, ['purchase_price' => 'abc'])->assertSessionHasErrors('purchase_price');
        $this->edit($item, ['purchase_price' => '-5'])->assertSessionHasErrors('purchase_price');
        $this->edit($item, ['purchase_price' => '99 999 999 999'])->assertSessionHasErrors('purchase_price');
    }

    public function test_priority_must_be_between_one_and_three(): void
    {
        $item = $this->item();

        $this->edit($item, ['priority' => 0])->assertSessionHasErrors('priority');
        $this->edit($item, ['priority' => 4])->assertSessionHasErrors('priority');
        $this->edit($item, ['priority' => 3])->assertSessionHasNoErrors();
        $this->assertSame(3, $item->fresh()->priority);
        $this->edit($item, ['priority' => null])->assertSessionHasNoErrors();
        $this->assertNull($item->fresh()->priority);
    }

    public function test_unknown_status_is_refused(): void
    {
        $this->edit($this->item(), ['status' => 'stolen'])->assertSessionHasErrors('status');
    }

    public function test_sold_requires_the_item_to_be_for_sale(): void
    {
        foreach (['to_buy', 'bought', 'equipped'] as $status) {
            $item = $this->item();
            $item->update(['status' => $status, 'sale_price' => 100000]);

            $this->edit($item, ['status' => 'sold'])->assertSessionHasErrors('status');
            $this->assertSame(ItemStatus::from($status), $item->fresh()->status);
            $this->assertNull($item->fresh()->sold_at);
        }
    }

    public function test_for_sale_requires_a_sale_price(): void
    {
        $item = $this->item();
        $item->update(['status' => ItemStatus::Bought, 'purchase_price' => 90000]);

        $this->edit($item, ['status' => 'for_sale'])->assertSessionHasErrors('sale_price');
        $this->assertSame(ItemStatus::Bought, $item->fresh()->status);

        $this->edit($item, ['status' => 'for_sale', 'sale_price' => ''])->assertSessionHasErrors('sale_price');
        $this->assertSame(ItemStatus::Bought, $item->fresh()->status);
    }

    public function test_full_lifecycle_sets_the_dates(): void
    {
        $item = $this->item();

        $this->edit($item, ['name' => 'Masque', 'status' => 'bought', 'purchase_price' => '90k'])->assertSessionHasNoErrors();
        $item->refresh();
        $this->assertSame(ItemStatus::Bought, $item->status);
        $this->assertNotNull($item->purchased_at);
        $this->assertNull($item->listed_at);

        $this->edit($item, ['status' => 'for_sale', 'sale_price' => '120k'])->assertSessionHasNoErrors();
        $item->refresh();
        $this->assertSame(ItemStatus::ForSale, $item->status);
        $this->assertSame(120000, $item->sale_price);
        $this->assertNotNull($item->listed_at);
        $this->assertNull($item->sold_at);

        $this->edit($item, ['status' => 'sold'])->assertSessionHasNoErrors();
        $item->refresh();
        $this->assertSame(ItemStatus::Sold, $item->status);
        $this->assertNotNull($item->sold_at);
        $this->assertNotNull($item->listed_at);
        $this->assertNotNull($item->purchased_at);
        $this->assertSame(120000, $item->sale_price);
    }

    public function test_withdrawing_from_sale_clears_the_listing_dates(): void
    {
        $item = $this->item();
        $this->edit($item, ['status' => 'bought', 'purchase_price' => 90000]);
        $this->edit($item, ['status' => 'for_sale', 'sale_price' => 120000]);
        $this->assertNotNull($item->fresh()->listed_at);

        $this->edit($item, ['status' => 'equipped'])->assertSessionHasNoErrors();

        $item->refresh();
        $this->assertSame(ItemStatus::Equipped, $item->status);
        $this->assertNull($item->listed_at);
        $this->assertNull($item->sold_at);
        $this->assertNotNull($item->purchased_at);
    }

    public function test_relisting_with_a_new_price_keeps_the_item_for_sale(): void
    {
        $item = $this->item();
        $this->edit($item, ['status' => 'bought', 'purchase_price' => 90000]);
        $this->edit($item, ['status' => 'for_sale', 'sale_price' => 120000]);

        $this->edit($item, ['sale_price' => 110000])->assertSessionHasNoErrors();

        $item->refresh();
        $this->assertSame(ItemStatus::ForSale, $item->status);
        $this->assertSame(110000, $item->sale_price);
        $this->assertSame(1, ItemEvent::where('set_item_id', $item->id)->where('type', ItemEventType::Relisted->value)->count());
    }

    public function test_an_empty_patch_changes_nothing_and_writes_no_event(): void
    {
        $item = $this->item();
        $this->edit($item, ['status' => 'bought']);
        $count = ItemEvent::count();

        $this->edit($item, ['status' => 'bought'])->assertSessionHasNoErrors();

        $this->assertSame($count, ItemEvent::count());
    }

    public function test_other_users_cannot_update_add_or_remove_lines(): void
    {
        $item = $this->item();
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->patch(route('items.update', $item), ['name' => 'Hack'])->assertForbidden();
        $this->actingAs($intruder)->delete(route('items.destroy', $item))->assertForbidden();
        $this->actingAs($intruder)->post(route('sets.items.store', $this->set), ['slot_id' => $this->slotId('hat')])->assertForbidden();

        $this->assertNull($item->fresh()->name);
        $this->assertNotSoftDeleted($item);
    }

    public function test_the_lines_of_the_equipment_slots_cannot_be_removed(): void
    {
        foreach (['hat', 'cloak', 'amulet', 'ring', 'belt', 'boots', 'shield'] as $slug) {
            $item = $this->item($slug);

            $this->actingAs($this->user)->delete(route('items.destroy', $item))->assertSessionHasErrors('slot_id');

            $this->assertNotSoftDeleted($item);
        }

        $this->assertSame(16, $this->set->items()->count());
    }

    public function test_removing_a_line_soft_deletes_it_and_keeps_its_history(): void
    {
        $item = $this->item('weapon');
        $this->edit($item, ['status' => 'bought', 'purchase_price' => 90000]);
        $events = ItemEvent::where('set_item_id', $item->id)->count();
        $this->assertGreaterThan(0, $events);

        $this->actingAs($this->user)->delete(route('items.destroy', $item))->assertRedirect();

        $this->assertSoftDeleted($item);
        $this->assertSame($events, ItemEvent::where('set_item_id', $item->id)->count());
        $this->assertSame(15, $this->set->items()->count());
    }
}
