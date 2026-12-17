<?php

namespace Tests\Feature\Sets;

use App\Actions\Sets\CreateEquipmentSet;
use App\Domain\Sets\EquipmentSetData;
use App\Domain\Sets\ItemEventType;
use App\Domain\Sets\ItemStatus;
use App\Models\Character;
use App\Models\User;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClearSetItemTest extends TestCase
{
    use RefreshDatabase;

    public function test_clearing_a_fixed_line_empties_it_and_keeps_the_line(): void
    {
        $this->seed(ReferenceDataSeeder::class);
        $user = User::factory()->create();
        $set = app(CreateEquipmentSet::class)->handle(
            Character::factory()->for($user)->create(),
            new EquipmentSetData('Stuff 80'),
        );
        $hat = $set->items()->whereHas('slot', fn ($q) => $q->where('slug', 'hat'))->firstOrFail();
        $hat->update(['name' => 'Coiffe', 'status' => ItemStatus::Bought, 'purchase_price' => 1000]);

        $this->actingAs($user)->post(route('items.clear', $hat))->assertRedirect();

        $hat->refresh();
        $this->assertNull($hat->name);
        $this->assertNull($hat->purchase_price);
        $this->assertSame(ItemStatus::ToBuy, $hat->status);
        $this->assertTrue($hat->events()->where('type', ItemEventType::Cleared->value)->exists());
    }

    public function test_another_user_cannot_clear_a_line(): void
    {
        $this->seed(ReferenceDataSeeder::class);
        $set = app(CreateEquipmentSet::class)->handle(
            Character::factory()->for(User::factory()->create())->create(),
            new EquipmentSetData('Stuff 80'),
        );

        $this->actingAs(User::factory()->create())
            ->post(route('items.clear', $set->items()->firstOrFail()))
            ->assertForbidden();
    }
}
