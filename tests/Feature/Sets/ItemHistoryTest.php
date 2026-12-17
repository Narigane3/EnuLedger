<?php

namespace Tests\Feature\Sets;

use App\Actions\Sets\CreateEquipmentSet;
use App\Domain\Sets\EquipmentSetData;
use App\Domain\Sets\ItemEventType;
use App\Models\Character;
use App\Models\EquipmentSet;
use App\Models\ItemEvent;
use App\Models\SetItem;
use App\Models\User;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ItemHistoryTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private EquipmentSet $set;

    private SetItem $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ReferenceDataSeeder::class);
        $this->user = User::factory()->create();
        $this->set = app(CreateEquipmentSet::class)->handle(
            Character::factory()->for($this->user)->create(),
            new EquipmentSetData('Stuff 80'),
        );
        $this->item = $this->set->items()->whereHas('slot', fn ($q) => $q->where('slug', 'weapon'))->firstOrFail();
    }

    /** @param array<string, mixed> $data */
    private function edit(array $data): void
    {
        $this->actingAs($this->user)->patch(route('items.update', $this->item), $data)->assertSessionHasNoErrors();
    }

    /** @return list<string> event types, oldest first */
    private function types(): array
    {
        return ItemEvent::where('set_item_id', $this->item->id)->orderBy('id')->get()
            ->map(fn (ItemEvent $e) => $e->type->value)->all();
    }

    public function test_refilling_a_freed_place_records_a_created_event_with_the_actor(): void
    {
        $this->actingAs($this->user)->delete(route('items.destroy', $this->item));
        $this->actingAs($this->user)->post(route('sets.items.store', $this->set), ['slot_id' => $this->item->slot_id])
            ->assertSessionHasNoErrors();

        $event = ItemEvent::where('type', ItemEventType::Created->value)->firstOrFail();
        $this->assertSame($this->user->id, $event->user_id);
        $this->assertSame('to_buy', $event->to_status->value);
        $this->assertNotSame($this->item->id, $event->set_item_id);
    }

    public function test_lifecycle_events_are_written_in_order(): void
    {
        $this->edit(['status' => 'bought', 'purchase_price' => 90000]);
        $this->edit(['status' => 'for_sale', 'sale_price' => 120000]);
        $this->edit(['sale_price' => 110000]);
        $this->edit(['status' => 'equipped']);
        $this->edit(['status' => 'for_sale', 'sale_price' => 115000]);
        $this->edit(['status' => 'sold']);

        $this->assertSame([
            'status_changed',  // to_buy -> bought
            'price_changed',   // purchase_price null -> 90000
            'listed',
            'relisted',
            'withdrawn',
            'listed',
            'sold',
        ], $this->types());
    }

    public function test_listing_does_not_duplicate_the_sale_price_as_a_price_change(): void
    {
        $this->edit(['status' => 'bought']);
        $this->edit(['status' => 'for_sale', 'sale_price' => 120000]);

        $this->assertSame(0, ItemEvent::where('type', ItemEventType::PriceChanged->value)->count());

        $listed = ItemEvent::where('type', ItemEventType::Listed->value)->firstOrFail();
        $this->assertSame(120000, $listed->amount);
        $this->assertSame('bought', $listed->from_status->value);
        $this->assertSame('for_sale', $listed->to_status->value);
        $this->assertSame($this->user->id, $listed->user_id);

        $this->edit(['status' => 'sold']);
        $sold = ItemEvent::where('type', ItemEventType::Sold->value)->firstOrFail();
        $this->assertSame(120000, $sold->amount);
    }

    public function test_relisted_event_keeps_the_old_and_new_price(): void
    {
        $this->edit(['status' => 'bought']);
        $this->edit(['status' => 'for_sale', 'sale_price' => 120000]);
        $this->edit(['sale_price' => 110000]);

        $relisted = ItemEvent::where('type', ItemEventType::Relisted->value)->firstOrFail();
        $this->assertSame(110000, $relisted->amount);
        $this->assertEquals(
            ['field' => 'sale_price', 'from' => 120000, 'to' => 110000, 'tax' => 2200, 'tax_rate' => 2],
            $relisted->meta,
        );
    }

    public function test_price_changes_record_the_field_and_values(): void
    {
        $this->edit(['purchase_price' => '90k']);
        $this->edit(['purchase_price' => '95k']);
        $this->edit(['estimated_price' => '100k']);

        $events = ItemEvent::where('type', ItemEventType::PriceChanged->value)->orderBy('id')->get();
        $this->assertCount(3, $events);
        $this->assertSame(['field' => 'purchase_price', 'from' => null, 'to' => 90000], $events[0]->meta);
        $this->assertSame(['field' => 'purchase_price', 'from' => 90000, 'to' => 95000], $events[1]->meta);
        $this->assertSame(95000, $events[1]->amount);
        $this->assertSame(['field' => 'estimated_price', 'from' => null, 'to' => 100000], $events[2]->meta);
    }

    public function test_history_endpoint_returns_events_newest_first(): void
    {
        $this->edit(['status' => 'bought']);
        $this->edit(['status' => 'for_sale', 'sale_price' => 120000]);
        $this->edit(['status' => 'sold']);

        $response = $this->actingAs($this->user)->getJson(route('items.history', $this->item))->assertOk();

        $this->assertSame(['sold', 'listed', 'status_changed'], array_column($response->json(), 'type'));
        $response->assertJsonPath('0.amount', 120000)
            ->assertJsonPath('0.from', 'for_sale')
            ->assertJsonPath('0.to', 'sold')
            ->assertJsonStructure([['id', 'type', 'from', 'to', 'amount', 'meta', 'note', 'occurredAt']]);
    }

    public function test_history_endpoint_is_forbidden_to_other_users_and_guests(): void
    {
        $this->edit(['status' => 'bought']);

        $this->actingAs(User::factory()->create())->getJson(route('items.history', $this->item))->assertForbidden();

        auth()->logout();
        $this->getJson(route('items.history', $this->item))->assertUnauthorized();
    }

    public function test_history_remains_readable_after_the_line_is_removed(): void
    {
        $this->edit(['status' => 'bought']);
        $this->actingAs($this->user)->delete(route('items.destroy', $this->item));

        $this->assertSame(1, ItemEvent::where('set_item_id', $this->item->id)->count());
    }

    public function test_events_are_append_only(): void
    {
        $this->edit(['status' => 'bought']);
        $event = ItemEvent::firstOrFail();

        $this->assertFalse($event->update(['note' => 'tampered', 'amount' => 1]));
        $this->assertFalse($event->delete());

        $event->refresh();
        $this->assertNull($event->note);
        $this->assertNull($event->amount);
        $this->assertDatabaseHas('item_events', ['id' => $event->id]);
    }
}
