<?php

namespace Tests\Feature\Sets;

use App\Actions\Sets\CreateEquipmentSet;
use App\Domain\Sets\EquipmentSetData;
use App\Domain\Sets\ItemStatus;
use App\Models\Character;
use App\Models\EquipmentSet;
use App\Models\User;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EquipmentSetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ReferenceDataSeeder::class);
    }

    private function makeSet(Character $character, string $name = 'Stuff 80'): EquipmentSet
    {
        return app(CreateEquipmentSet::class)->handle($character, new EquipmentSetData($name));
    }

    private function slotCount(EquipmentSet $set, string $slug): int
    {
        return $set->items()->whereHas('slot', fn ($q) => $q->where('slug', $slug))->count();
    }

    public function test_creating_a_set_prefills_every_slot_place(): void
    {
        $user = User::factory()->create();
        $character = Character::factory()->for($user)->create();

        $response = $this->actingAs($user)->post(route('characters.sets.store', $character), ['name' => 'Stuff 80']);

        $set = EquipmentSet::firstOrFail();
        $response->assertRedirect(route('sets.show', $set));
        $this->assertSame($character->id, $set->character_id);
        $this->assertSame(16, $set->items()->count());
        $this->assertSame(2, $this->slotCount($set, 'ring'));
        $this->assertSame(6, $this->slotCount($set, 'dofus'));
        $this->assertSame(1, $this->slotCount($set, 'pet-mount'));
        $this->assertSame(1, $this->slotCount($set, 'hat'));
        $this->assertSame(16, $set->items()->where('status', ItemStatus::ToBuy->value)->count());
    }

    public function test_set_name_is_required(): void
    {
        $user = User::factory()->create();
        $character = Character::factory()->for($user)->create();

        $this->actingAs($user)->post(route('characters.sets.store', $character), ['name' => ''])
            ->assertSessionHasErrors('name');
    }

    public function test_set_name_is_unique_per_character_case_insensitively(): void
    {
        $user = User::factory()->create();
        $character = Character::factory()->for($user)->create();
        $other = Character::factory()->for($user)->create();
        $this->makeSet($character, 'Stuff 80');

        $this->actingAs($user)->post(route('characters.sets.store', $character), ['name' => 'STUFF 80'])
            ->assertSessionHasErrors('name');
        $this->assertSame(1, EquipmentSet::where('character_id', $character->id)->count());

        $this->actingAs($user)->post(route('characters.sets.store', $other), ['name' => 'stuff 80'])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, EquipmentSet::where('character_id', $other->id)->count());
    }

    public function test_user_can_rename_a_set_keeping_its_own_name_but_not_a_sibling_name(): void
    {
        $user = User::factory()->create();
        $character = Character::factory()->for($user)->create();
        $set = $this->makeSet($character, 'Stuff 80');
        $this->makeSet($character, 'Stuff 100');

        $this->actingAs($user)->patch(route('sets.update', $set), ['name' => 'Stuff 80', 'notes' => 'Budget serré'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Budget serré', $set->fresh()->notes);

        $this->actingAs($user)->patch(route('sets.update', $set), ['name' => 'Stuff 120'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Stuff 120', $set->fresh()->name);

        $this->actingAs($user)->patch(route('sets.update', $set), ['name' => 'stuff 100'])
            ->assertSessionHasErrors('name');
        $this->assertSame('Stuff 120', $set->fresh()->name);
    }

    public function test_duplicating_a_set_copies_the_plan_and_resets_ownership(): void
    {
        $user = User::factory()->create();
        $character = Character::factory()->for($user)->create();
        $set = $this->makeSet($character, 'Stuff 80');

        $owned = $set->items()->orderBy('id')->first();
        $owned->update([
            'name' => 'Masque de Choudini',
            'status' => ItemStatus::Equipped,
            'purchase_price' => 90000,
            'sale_price' => 110000,
            'purchased_at' => now(),
        ]);
        $planned = $set->items()->orderBy('id')->skip(1)->first();
        $planned->update(['name' => 'Cape des Rebelles', 'estimated_price' => 79500, 'purchase_price' => 1, 'priority' => 2, 'notes' => 'a voir']);

        $response = $this->actingAs($user)->post(route('sets.duplicate', $set));

        $copy = EquipmentSet::where('name', 'Stuff 80 (copie)')->firstOrFail();
        $response->assertRedirect(route('sets.show', $copy));
        $this->assertSame($character->id, $copy->character_id);
        $this->assertSame(16, $copy->items()->count());
        $this->assertSame(16, $copy->items()->where('status', ItemStatus::ToBuy->value)->count());
        $this->assertSame(0, $copy->items()->whereNotNull('purchase_price')->count());
        $this->assertSame(0, $copy->items()->whereNotNull('sale_price')->count());
        $this->assertSame(0, $copy->items()->whereNotNull('purchased_at')->count());

        $copiedOwned = $copy->items()->where('name', 'Masque de Choudini')->firstOrFail();
        $this->assertSame(90000, $copiedOwned->estimated_price, 'estimated price falls back to the purchase price');
        $this->assertSame($owned->slot_id, $copiedOwned->slot_id);

        $copiedPlanned = $copy->items()->where('name', 'Cape des Rebelles')->firstOrFail();
        $this->assertSame(79500, $copiedPlanned->estimated_price);
        $this->assertSame(2, $copiedPlanned->priority);
        $this->assertSame('a voir', $copiedPlanned->notes);

        // The source set is untouched.
        $this->assertSame(ItemStatus::Equipped, $owned->fresh()->status);
        $this->assertSame(90000, $owned->fresh()->purchase_price);
    }

    public function test_duplicating_twice_numbers_the_copies(): void
    {
        $user = User::factory()->create();
        $set = $this->makeSet(Character::factory()->for($user)->create(), 'Stuff 80');

        $this->actingAs($user)->post(route('sets.duplicate', $set));
        $this->actingAs($user)->post(route('sets.duplicate', $set));

        $names = EquipmentSet::orderBy('id')->pluck('name')->all();
        $this->assertSame(['Stuff 80', 'Stuff 80 (copie)', 'Stuff 80 (copie) 2'], $names);
    }

    public function test_user_can_soft_delete_a_set(): void
    {
        $user = User::factory()->create();
        $character = Character::factory()->for($user)->create();
        $set = $this->makeSet($character);

        $this->actingAs($user)->delete(route('sets.destroy', $set))
            ->assertRedirect(route('characters.show', $character));

        $this->assertSoftDeleted($set);
    }

    public function test_another_user_gets_403_on_every_set_route(): void
    {
        $set = $this->makeSet(Character::factory()->create());
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get(route('sets.show', $set))->assertForbidden();
        $this->actingAs($intruder)->patch(route('sets.update', $set), ['name' => 'Hack'])->assertForbidden();
        $this->actingAs($intruder)->delete(route('sets.destroy', $set))->assertForbidden();
        $this->actingAs($intruder)->post(route('sets.duplicate', $set))->assertForbidden();

        $this->assertNotSoftDeleted($set);
        $this->assertSame(1, EquipmentSet::count());
    }

    public function test_storing_a_set_on_someone_elses_character_is_forbidden(): void
    {
        $character = Character::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('characters.sets.store', $character), ['name' => 'Stuff'])
            ->assertForbidden();

        $this->assertSame(0, EquipmentSet::count());
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $set = $this->makeSet(Character::factory()->create());

        $this->get(route('sets.show', $set))->assertRedirect(route('login'));
    }

    public function test_show_page_exposes_items_and_slots(): void
    {
        $user = User::factory()->create();
        $character = Character::factory()->for($user)->create();
        $set = $this->makeSet($character, 'Stuff 80');

        $this->actingAs($user)->get(route('sets.show', $set))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('sets/show')
                ->where('set.name', 'Stuff 80')
                ->where('character.id', $character->id)
                ->has('items', 16)
                ->has('slots', 10)
                ->where('items.0.slot.slug', 'hat')
                ->where('items.0.status', 'to_buy'));
    }

    public function test_character_show_page_exposes_its_sets(): void
    {
        $user = User::factory()->create();
        $character = Character::factory()->for($user)->create();
        $this->makeSet($character, 'Stuff 80');
        $this->makeSet($character, 'Stuff 100');
        $this->makeSet(Character::factory()->for($user)->create(), 'Other character set');

        $this->actingAs($user)->get(route('characters.show', $character))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('characters/show')
                ->has('sets', 2)
                ->where('sets.0.name', 'Stuff 100')
                ->where('sets.1.name', 'Stuff 80'));
    }
}
