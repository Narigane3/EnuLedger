<?php

namespace Tests\Feature\Catalog;

use App\Models\CatalogItem;
use App\Models\Character;
use App\Models\EquipmentSet;
use App\Models\Server;
use App\Models\SetItem;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

class CatalogSetPickerTest extends CatalogTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->sync();
        Http::preventStrayRequests();
    }

    private function setFor(User $user, string $character, string $set, string $server = 'Brial'): EquipmentSet
    {
        $serverModel = Server::query()->where('name', $server)->first() ?? Server::factory()->create(['name' => $server]);
        $owner = Character::factory()->for($user)->create(['name' => $character, 'server_id' => $serverModel->id]);

        return EquipmentSet::factory()->for($owner)->create(['name' => $set]);
    }

    private function item(string $name): CatalogItem
    {
        return CatalogItem::where('name', $name)->firstOrFail();
    }

    public function test_my_sets_lists_only_my_sets_by_character_then_name(): void
    {
        $user = User::factory()->create();
        $this->setFor($user, 'Zorro', 'Stuff B');
        $this->setFor($user, 'Aldo', 'Stuff Z', 'Dakal');
        $this->setFor($user, 'Aldo', 'Stuff A', 'Dakal');
        $this->setFor(User::factory()->create(), 'Intrus', 'Secret');

        $deleted = $this->setFor($user, 'Aldo', 'Supprimé', 'Dakal');
        $deleted->delete();

        $expected = ['Aldo/Stuff A/Dakal', 'Aldo/Stuff Z/Dakal', 'Zorro/Stuff B/Brial'];

        foreach ([route('catalog.index'), route('catalog.show', $this->item('Cape Bouffante'))] as $url) {
            $this->actingAs($user)->get($url)->assertInertia(fn (Assert $page) => $page
                ->has('mySets', 3)
                ->has('mySets.0', fn (Assert $row) => $row->hasAll(['id', 'name', 'characterName', 'serverName']))
                ->where('mySets', fn ($sets) => collect($sets)->map(fn ($s) => "{$s['characterName']}/{$s['name']}/{$s['serverName']}")->all() === $expected));
        }
    }

    public function test_for_set_exposes_the_target_set_and_marks_items_already_in_it(): void
    {
        $user = User::factory()->create();
        $set = $this->setFor($user, 'Aldo', 'Stuff 20');
        $cape = $this->item('Cape Bouffante');
        SetItem::factory()->for($set, 'equipmentSet')->create(['name' => $cape->name, 'catalog_item_id' => $cape->id]);

        $this->actingAs($user)->get(route('catalog.index', ['for_set' => $set->id, 'q' => 'Bouf']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.for_set', $set->id)
                ->where('targetSet', ['id' => $set->id, 'name' => 'Stuff 20', 'characterName' => 'Aldo'])
                ->where('items.data', fn ($rows) => collect($rows)->every(fn ($row) => $row['inTargetSet'] === ($row['id'] === $cape->id))
                    && collect($rows)->contains(fn ($row) => $row['inTargetSet'] === true)));
    }

    public function test_a_linked_line_that_was_deleted_no_longer_counts(): void
    {
        $user = User::factory()->create();
        $set = $this->setFor($user, 'Aldo', 'Stuff 20');
        $cape = $this->item('Cape Bouffante');
        SetItem::factory()->for($set, 'equipmentSet')->create(['name' => $cape->name, 'catalog_item_id' => $cape->id])->delete();

        $this->actingAs($user)->get(route('catalog.index', ['for_set' => $set->id, 'q' => 'Cape Bouffante']))
            ->assertInertia(fn (Assert $page) => $page->where('items.data.0.inTargetSet', false));
    }

    public function test_without_for_set_there_is_no_target_and_nothing_is_marked(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('catalog.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('targetSet', null)
                ->where('filters.for_set', null)
                ->where('items.data', fn ($rows) => collect($rows)->every(fn ($row) => $row['inTargetSet'] === false)));
    }

    public function test_someone_elses_or_unknown_set_is_ignored(): void
    {
        $user = User::factory()->create();
        $foreign = $this->setFor(User::factory()->create(), 'Intrus', 'Secret');

        foreach ([$foreign->id, 999999] as $id) {
            $this->actingAs($user)->get(route('catalog.index', ['for_set' => $id]))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page->where('targetSet', null)->where('filters.for_set', null));
        }
    }

    public function test_a_deleted_set_is_ignored(): void
    {
        $user = User::factory()->create();
        $set = $this->setFor($user, 'Aldo', 'Stuff 20');
        $set->delete();

        $this->actingAs($user)->get(route('catalog.index', ['for_set' => $set->id]))
            ->assertInertia(fn (Assert $page) => $page->where('targetSet', null));
    }
}
