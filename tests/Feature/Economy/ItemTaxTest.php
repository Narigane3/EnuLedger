<?php

namespace Tests\Feature\Economy;

use App\Actions\Economy\UpdateHdvTaxRate;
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

class ItemTaxTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Character $character;

    private EquipmentSet $set;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ReferenceDataSeeder::class);
        $this->user = User::factory()->create();
        $this->character = Character::factory()->for($this->user)->create();
        $this->set = $this->makeSet($this->character, 'Stuff 80');
    }

    private function makeSet(Character $character, string $name): EquipmentSet
    {
        return app(CreateEquipmentSet::class)->handle($character, new EquipmentSetData($name));
    }

    private function hat(): SetItem
    {
        return $this->set->items()->whereHas('slot', fn ($q) => $q->where('slug', 'hat'))->firstOrFail();
    }

    /** @param array<string, mixed> $data */
    private function edit(SetItem $item, array $data, ?User $as = null): void
    {
        $this->actingAs($as ?? $this->user)->patch(route('items.update', $item), $data)->assertSessionHasNoErrors();
    }

    public function test_listing_pays_the_tax_and_records_it(): void
    {
        $item = $this->hat();
        $this->edit($item, ['status' => 'bought', 'purchase_price' => 100000]);
        $this->edit($item, ['status' => 'for_sale', 'sale_price' => 120000]);

        $item->refresh();
        $this->assertSame(2400, $item->tax_paid);
        $this->assertEquals(2.0, $item->tax_rate);

        $listed = ItemEvent::where('type', ItemEventType::Listed->value)->firstOrFail();
        $this->assertSame(120000, $listed->amount);
        $this->assertEquals(2400, $listed->meta['tax']);
        $this->assertEquals(2, $listed->meta['tax_rate']);
    }

    public function test_relisting_at_another_price_adds_a_second_tax(): void
    {
        $item = $this->hat();
        $this->edit($item, ['status' => 'bought', 'purchase_price' => 100000]);
        $this->edit($item, ['status' => 'for_sale', 'sale_price' => 120000]);
        $this->edit($item, ['sale_price' => 110000]);

        $item->refresh();
        $this->assertSame(2400 + 2200, $item->tax_paid);

        $relisted = ItemEvent::where('type', ItemEventType::Relisted->value)->firstOrFail();
        $this->assertEquals(['field' => 'sale_price', 'from' => 120000, 'to' => 110000, 'tax' => 2200, 'tax_rate' => 2], $relisted->meta);
    }

    public function test_withdrawing_keeps_the_tax_paid(): void
    {
        $item = $this->hat();
        $this->edit($item, ['status' => 'bought', 'purchase_price' => 100000]);
        $this->edit($item, ['status' => 'for_sale', 'sale_price' => 120000]);
        $this->edit($item, ['status' => 'bought']);

        $item->refresh();
        $this->assertSame(2400, $item->tax_paid);
        $this->assertNull($item->listed_at);
    }

    public function test_changing_the_rate_does_not_alter_recorded_taxes_but_applies_to_the_next_listing(): void
    {
        $item = $this->hat();
        $this->edit($item, ['status' => 'bought', 'purchase_price' => 100000]);
        $this->edit($item, ['status' => 'for_sale', 'sale_price' => 120000]);

        app(UpdateHdvTaxRate::class)->handle($this->user, 5.0);

        $item->refresh();
        $this->assertSame(2400, $item->tax_paid);
        $this->assertEquals(2.0, $item->tax_rate);

        $this->edit($item, ['sale_price' => 100000]);

        $item->refresh();
        $this->assertSame(2400 + 5000, $item->tax_paid);
        $this->assertEquals(5.0, $item->tax_rate);
    }

    public function test_sold_event_carries_the_net_resale(): void
    {
        $item = $this->hat();
        $this->edit($item, ['status' => 'bought', 'purchase_price' => 100000]);
        $this->edit($item, ['status' => 'for_sale', 'sale_price' => 120000]);
        $this->edit($item, ['status' => 'sold']);

        $sold = ItemEvent::where('type', ItemEventType::Sold->value)->firstOrFail();
        $this->assertSame(120000, $sold->amount);
        $this->assertEquals(117600, $sold->meta['net']);
    }

    public function test_setting_a_sale_price_on_an_item_not_for_sale_pays_no_tax(): void
    {
        $item = $this->hat();
        $this->edit($item, ['status' => 'bought', 'purchase_price' => 100000]);
        $this->edit($item, ['sale_price' => 120000]);

        $item->refresh();
        $this->assertSame(0, $item->tax_paid);
        $this->assertNull($item->tax_rate);
    }

    public function test_a_transfer_keeps_the_tax_paid(): void
    {
        $other = Character::factory()->for($this->user)->create(['server_id' => $this->character->server_id]);
        $target = $this->makeSet($other, 'Stuff cible');

        $item = $this->hat();
        $this->edit($item, ['status' => 'bought', 'purchase_price' => 100000]);
        $this->edit($item, ['status' => 'for_sale', 'sale_price' => 120000]);

        $this->actingAs($this->user)->post(route('items.transfer', $item), ['target_set_id' => $target->id])
            ->assertSessionHasNoErrors();

        $item->refresh();
        $this->assertSame($target->id, $item->equipment_set_id);
        $this->assertSame(2400, $item->tax_paid);
        $this->assertSame(100000, $item->purchase_price);
    }

    public function test_each_user_is_taxed_with_their_own_rate(): void
    {
        $other = User::factory()->create();
        app(UpdateHdvTaxRate::class)->handle($other, 0.0);
        $otherSet = $this->makeSet(Character::factory()->for($other)->create(), 'Stuff autre');
        $otherHat = $otherSet->items()->whereHas('slot', fn ($q) => $q->where('slug', 'hat'))->firstOrFail();

        $this->edit($otherHat, ['status' => 'bought', 'purchase_price' => 100000], $other);
        $this->edit($otherHat, ['status' => 'for_sale', 'sale_price' => 120000], $other);

        $mine = $this->hat();
        $this->edit($mine, ['status' => 'bought', 'purchase_price' => 100000]);
        $this->edit($mine, ['status' => 'for_sale', 'sale_price' => 120000]);

        $this->assertSame(0, $otherHat->refresh()->tax_paid);
        $this->assertSame(2400, $mine->refresh()->tax_paid);
    }
}
