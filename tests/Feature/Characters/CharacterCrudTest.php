<?php

namespace Tests\Feature\Characters;

use App\Models\BreedClass;
use App\Models\Character;
use App\Models\Server;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CharacterCrudTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{name: string, breed_class_id: int, server_id: int, notes: string}
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Enutrofix',
            'breed_class_id' => BreedClass::factory()->create()->id,
            'server_id' => Server::factory()->create()->id,
            'notes' => 'Stuff 80',
        ], $overrides);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('characters.index'))->assertRedirect(route('login'));
        $this->post(route('characters.store'), [])->assertRedirect(route('login'));
    }

    public function test_index_lists_only_my_characters(): void
    {
        $user = User::factory()->create();
        Character::factory()->for($user)->create(['name' => 'Mine']);
        Character::factory()->create(['name' => 'NotMine']);

        $this->actingAs($user)->get(route('characters.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('characters/index')
                ->has('characters', 1)
                ->where('characters.0.name', 'Mine'));
    }

    public function test_create_page_exposes_reference_lists(): void
    {
        BreedClass::factory()->count(2)->create();
        Server::factory()->count(3)->create();

        $this->actingAs(User::factory()->create())->get(route('characters.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('characters/create')
                ->has('breedClasses', 2)
                ->has('servers', 3));
    }

    public function test_user_can_create_a_character(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('characters.store'), $this->payload());

        $character = Character::firstOrFail();
        $response->assertRedirect(route('characters.show', $character));
        $this->assertSame($user->id, $character->user_id);
        $this->assertSame('Enutrofix', $character->name);
    }

    public function test_creation_validates_required_fields_and_references(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('characters.store'), ['name' => '', 'breed_class_id' => 999, 'server_id' => 999])
            ->assertSessionHasErrors(['name', 'breed_class_id', 'server_id']);
    }

    public function test_name_must_be_unique_per_user_and_server_case_insensitively(): void
    {
        $user = User::factory()->create();
        $existing = Character::factory()->for($user)->create(['name' => 'Enutrofix']);

        $this->actingAs($user)
            ->post(route('characters.store'), $this->payload([
                'name' => 'ENUTROFIX',
                'server_id' => $existing->server_id,
            ]))
            ->assertSessionHasErrors('name');

        $this->assertSame(1, Character::count());
    }

    public function test_same_name_is_allowed_on_another_server_or_for_another_user(): void
    {
        $user = User::factory()->create();
        $existing = Character::factory()->for($user)->create(['name' => 'Enutrofix']);

        $this->actingAs($user)->post(route('characters.store'), $this->payload(['name' => 'Enutrofix']))
            ->assertSessionHasNoErrors();

        $this->actingAs(User::factory()->create())
            ->post(route('characters.store'), $this->payload([
                'name' => 'Enutrofix',
                'server_id' => $existing->server_id,
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame(3, Character::count());
    }

    public function test_user_can_update_a_character_keeping_its_own_name(): void
    {
        $user = User::factory()->create();
        $character = Character::factory()->for($user)->create(['name' => 'Enutrofix']);

        $this->actingAs($user)
            ->put(route('characters.update', $character), $this->payload([
                'name' => 'Enutrofix',
                'server_id' => $character->server_id,
                'notes' => 'Nouvelle note',
            ]))
            ->assertRedirect(route('characters.show', $character));

        $this->assertSame('Nouvelle note', $character->fresh()->notes);
    }

    public function test_user_can_soft_delete_a_character(): void
    {
        $user = User::factory()->create();
        $character = Character::factory()->for($user)->create();

        $this->actingAs($user)->delete(route('characters.destroy', $character))
            ->assertRedirect(route('characters.index'));

        $this->assertSoftDeleted($character);
    }

    public function test_a_soft_deleted_name_can_be_reused(): void
    {
        $user = User::factory()->create();
        $character = Character::factory()->for($user)->create(['name' => 'Enutrofix']);
        $character->delete();

        $this->actingAs($user)
            ->post(route('characters.store'), $this->payload([
                'name' => 'Enutrofix',
                'server_id' => $character->server_id,
            ]))
            ->assertSessionHasNoErrors();
    }

    public function test_user_cannot_access_someone_elses_character(): void
    {
        $character = Character::factory()->create();
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get(route('characters.show', $character))->assertForbidden();
        $this->actingAs($intruder)->get(route('characters.edit', $character))->assertForbidden();
        $this->actingAs($intruder)->put(route('characters.update', $character), $this->payload())->assertForbidden();
        $this->actingAs($intruder)->delete(route('characters.destroy', $character))->assertForbidden();

        $this->assertNotSoftDeleted($character);
    }
}
