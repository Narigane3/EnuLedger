<?php

namespace Tests\Feature\Trash;

use App\Actions\Characters\DeleteCharacter;
use App\Models\Character;
use App\Models\EquipmentSet;
use App\Models\SetItem;
use App\Models\User;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TrashTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ReferenceDataSeeder::class);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('trash.index'))->assertRedirect(route('login'));
        $this->post(route('trash.characters.restore', 1))->assertRedirect(route('login'));
    }

    public function test_it_lists_only_my_deleted_characters_and_sets_with_days_left(): void
    {
        $user = User::factory()->create();
        $character = Character::factory()->for($user)->create(['name' => 'Perdu']);
        $character->delete();
        Character::withTrashed()->whereKey($character->id)->update(['deleted_at' => now()->subDays(10)]);

        $alive = Character::factory()->for($user)->create(['name' => 'Vivant']);
        $set = EquipmentSet::factory()->for($alive)->create(['name' => 'Stuff supprimé']);
        $set->delete();

        // Not mine / still alive / set of a deleted character
        Character::factory()->create()->delete();
        EquipmentSet::factory()->for($alive)->create(['name' => 'Stuff vivant']);
        $hidden = EquipmentSet::factory()->for($character)->create(['name' => 'Stuff du perdu']);
        $hidden->delete();

        $this->actingAs($user)->get(route('trash.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('trash/index')
                ->has('characters', 1)
                ->has('characters.0', fn (Assert $row) => $row
                    ->where('name', 'Perdu')->where('daysLeft', 20)
                    ->hasAll(['id', 'breedClass', 'server', 'deletedAt']))
                ->has('sets', 1)
                ->has('sets.0', fn (Assert $row) => $row
                    ->where('name', 'Stuff supprimé')->where('characterName', 'Vivant')->where('daysLeft', 30)
                    ->hasAll(['id', 'deletedAt'])));
    }

    public function test_a_character_can_be_restored_with_the_sets_deleted_with_it(): void
    {
        $user = User::factory()->create();
        $character = Character::factory()->for($user)->create();
        $together = EquipmentSet::factory()->for($character)->create();
        $earlier = EquipmentSet::factory()->for($character)->create();

        $earlier->delete();
        EquipmentSet::withTrashed()->whereKey($earlier->id)->update(['deleted_at' => now()->subDays(3)]);
        $together->delete();
        $character->delete();

        $this->actingAs($user)->post(route('trash.characters.restore', $character->id))
            ->assertRedirect(route('characters.show', $character));

        $this->assertNull($character->fresh()->deleted_at);
        $this->assertNull($together->fresh()->deleted_at);
        $this->assertNotNull(EquipmentSet::withTrashed()->find($earlier->id)->deleted_at);
    }

    public function test_deleting_then_restoring_through_the_real_use_cases_works(): void
    {
        $user = User::factory()->create();
        $character = Character::factory()->for($user)->create();
        EquipmentSet::factory()->for($character)->create();

        app(DeleteCharacter::class)->handle($character);
        $this->actingAs($user)->post(route('trash.characters.restore', $character->id))->assertRedirect();

        $this->assertSame(1, Character::count());
        $this->assertSame(1, EquipmentSet::count());
    }

    public function test_a_set_can_be_restored(): void
    {
        $user = User::factory()->create();
        $set = EquipmentSet::factory()->for(Character::factory()->for($user))->create();
        $set->delete();

        $this->actingAs($user)->post(route('trash.sets.restore', $set->id))
            ->assertRedirect(route('sets.show', $set));

        $this->assertNull($set->fresh()->deleted_at);
    }

    public function test_restoring_someone_elses_data_is_a_404(): void
    {
        $owner = User::factory()->create();
        $character = Character::factory()->for($owner)->create();
        $character->delete();
        $set = EquipmentSet::factory()->for(Character::factory()->for($owner))->create();
        $set->delete();

        $intruder = User::factory()->create();
        $this->actingAs($intruder)->post(route('trash.characters.restore', $character->id))->assertNotFound();
        $this->post(route('trash.sets.restore', $set->id))->assertNotFound();

        $this->assertNotNull(Character::withTrashed()->find($character->id)->deleted_at);
    }

    public function test_a_set_whose_character_is_deleted_cannot_be_restored_alone(): void
    {
        $user = User::factory()->create();
        $character = Character::factory()->for($user)->create();
        $set = EquipmentSet::factory()->for($character)->create();
        $set->delete();
        $character->delete();

        $this->actingAs($user)->post(route('trash.sets.restore', $set->id))->assertNotFound();
    }

    public function test_a_name_collision_on_restore_is_refused(): void
    {
        $user = User::factory()->create();
        $old = Character::factory()->for($user)->create(['name' => 'Enutrofix']);
        $old->delete();
        Character::factory()->for($user)->create(['name' => 'enutrofix', 'server_id' => $old->server_id]);

        $this->actingAs($user)->post(route('trash.characters.restore', $old->id))->assertSessionHasErrors('name');

        $this->assertNotNull(Character::withTrashed()->find($old->id)->deleted_at);
    }

    public function test_a_set_name_collision_on_restore_is_refused(): void
    {
        $user = User::factory()->create();
        $character = Character::factory()->for($user)->create();
        $old = EquipmentSet::factory()->for($character)->create(['name' => 'Stuff 80']);
        $old->delete();
        EquipmentSet::factory()->for($character)->create(['name' => 'stuff 80']);

        $this->actingAs($user)->post(route('trash.sets.restore', $old->id))->assertSessionHasErrors('name');
    }

    public function test_deleted_data_is_excluded_from_the_other_pages(): void
    {
        $user = User::factory()->create();
        $character = Character::factory()->for($user)->create();
        $character->delete();

        $this->actingAs($user)->get(route('characters.index'))
            ->assertInertia(fn (Assert $page) => $page->has('characters', 0));
        $this->get(route('characters.show', $character->id))->assertNotFound();
        $this->assertSame(0, SetItem::count());
    }
}
