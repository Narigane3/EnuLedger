<?php

namespace Tests\Feature\Admin;

use App\Models\BreedClass;
use App\Models\Character;
use App\Models\Server;
use App\Models\SetItem;
use App\Models\Slot;
use Inertia\Testing\AssertableInertia as Assert;

class ReferenceAdminTest extends AdminTestCase
{
    public function test_the_page_lists_classes_servers_and_slots_with_usage(): void
    {
        $class = BreedClass::where('slug', 'iop')->firstOrFail();
        Character::factory()->count(2)->create(['breed_class_id' => $class->id]);

        $this->actingAs($this->admin())->get(route('admin.referentials.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/referentials')
                ->has('classes', BreedClass::count())
                ->has('servers', Server::count())
                ->has('slots', Slot::count())
                ->where('classes', fn ($classes) => collect($classes)->firstWhere('slug', 'iop')['charactersCount'] === 2)
                ->has('slots.0', fn (Assert $slot) => $slot
                    ->hasAll(['id', 'name', 'slug', 'group', 'maxPerSet', 'sortOrder', 'itemsCount'])));
    }

    public function test_a_class_can_be_created_with_a_generated_slug(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.referentials.store', 'classes'), ['name' => 'Nouvelle Classe'])
            ->assertRedirect();

        $this->assertDatabaseHas('breed_classes', ['name' => 'Nouvelle Classe', 'slug' => 'nouvelle-classe']);
    }

    public function test_a_generated_slug_gets_a_suffix_but_an_explicit_duplicate_is_refused(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.referentials.store', 'servers'), ['name' => 'Brial'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('servers', ['slug' => 'brial-2']);

        $this->post(route('admin.referentials.store', 'servers'), ['name' => 'Autre', 'slug' => 'brial'])
            ->assertSessionHasErrors('slug');
    }

    public function test_a_server_can_be_renamed_and_its_slug_changed(): void
    {
        $server = Server::create(['name' => 'Temporaire', 'slug' => 'temporaire']);

        $this->actingAs($this->admin())
            ->patch(route('admin.referentials.update', ['servers', $server->id]), ['name' => 'Définitif', 'slug' => 'definitif'])
            ->assertRedirect();

        $this->assertDatabaseHas('servers', ['id' => $server->id, 'name' => 'Définitif', 'slug' => 'definitif']);
    }

    public function test_a_slot_can_be_created_and_updated_but_its_slug_is_locked(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.referentials.store', 'slots'), [
            'name' => 'Trophée', 'slug' => 'trophy', 'group' => 'dofus', 'max_per_set' => 2, 'sort_order' => 20,
        ])->assertSessionHasNoErrors();

        $slot = Slot::where('slug', 'trophy')->firstOrFail();
        $this->assertSame(2, $slot->max_per_set);

        $this->patch(route('admin.referentials.update', ['slots', $slot->id]), [
            'name' => 'Trophées', 'slug' => 'renamed', 'group' => 'dofus', 'max_per_set' => 3,
        ])->assertSessionHasNoErrors();

        $slot->refresh();
        $this->assertSame('Trophées', $slot->name);
        $this->assertSame(3, $slot->max_per_set);
        $this->assertSame('trophy', $slot->slug);
    }

    public function test_slot_fields_are_validated(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.referentials.store', 'slots'), ['name' => 'X', 'group' => 'weird', 'max_per_set' => 11])
            ->assertSessionHasErrors(['group', 'max_per_set']);
        $this->post(route('admin.referentials.store', 'classes'), ['name' => ''])->assertSessionHasErrors('name');
        $this->post(route('admin.referentials.store', 'classes'), ['name' => 'Ok', 'slug' => 'Bad Slug'])
            ->assertSessionHasErrors('slug');
    }

    public function test_an_unknown_type_is_a_404(): void
    {
        $this->actingAs($this->admin())->post('/admin/referentials/weapons', ['name' => 'X'])->assertNotFound();
    }

    public function test_an_unused_entry_can_be_deleted(): void
    {
        $server = Server::create(['name' => 'Inutilisé', 'slug' => 'inutilise']);

        $this->actingAs($this->admin())
            ->delete(route('admin.referentials.destroy', ['servers', $server->id]))
            ->assertRedirect();

        $this->assertDatabaseMissing('servers', ['id' => $server->id]);
    }

    public function test_an_entry_in_use_is_refused_with_a_clear_error(): void
    {
        $character = Character::factory()->create();
        $this->actingAs($this->admin());

        $this->delete(route('admin.referentials.destroy', ['classes', $character->breed_class_id]))
            ->assertSessionHasErrors('reference');
        $this->delete(route('admin.referentials.destroy', ['servers', $character->server_id]))
            ->assertSessionHasErrors('reference');

        $this->assertDatabaseHas('breed_classes', ['id' => $character->breed_class_id]);
    }

    public function test_soft_deleted_characters_still_block_deletion(): void
    {
        $character = Character::factory()->create();
        $character->delete();

        $this->actingAs($this->admin())
            ->delete(route('admin.referentials.destroy', ['classes', $character->breed_class_id]))
            ->assertSessionHasErrors('reference');
    }

    public function test_a_slot_with_set_items_cannot_be_deleted(): void
    {
        $item = SetItem::factory()->create();

        $this->actingAs($this->admin())
            ->delete(route('admin.referentials.destroy', ['slots', $item->slot_id]))
            ->assertSessionHasErrors('reference');
    }

    public function test_deleting_a_missing_entry_is_a_404(): void
    {
        $this->actingAs($this->admin())->delete(route('admin.referentials.destroy', ['classes', 99999]))->assertNotFound();
    }
}
