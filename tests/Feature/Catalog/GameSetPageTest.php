<?php

namespace Tests\Feature\Catalog;

use App\Models\Character;
use App\Models\EquipmentSet;
use App\Models\GameSet;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

class GameSetPageTest extends CatalogTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->sync();
        Http::preventStrayRequests();
    }

    public function test_the_page_exposes_the_set_bonuses_by_piece_count_and_its_pieces(): void
    {
        $set = GameSet::where('name', 'Panoplie du Bouftou')->firstOrFail();

        $this->actingAs(User::factory()->create())->get(route('catalog.game-sets.show', $set))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('catalog/game-set')
                ->where('gameSet.id', $set->id)
                ->where('gameSet.name', 'Panoplie du Bouftou')
                ->where('gameSet.level', 20)
                ->where('gameSet.itemsCount', 8)
                ->has('gameSet.bonuses')
                ->where('gameSet.bonuses', fn ($bonuses) => collect($bonuses)->pluck('pieces')->all() === collect($bonuses)->pluck('pieces')->sort()->values()->all()
                    && isset($bonuses[0]['effects'][0]))
                ->has('gameSet.pieces', 8)
                ->has('gameSet.pieces.0', fn (Assert $piece) => $piece->hasAll(['id', 'name', 'level', 'type', 'slot', 'imageUrl']))
                ->has('mySets'));
    }

    public function test_pieces_follow_the_slot_order_of_the_stuff(): void
    {
        $set = GameSet::where('name', 'Panoplie du Bouftou')->firstOrFail();

        $this->actingAs(User::factory()->create())->get(route('catalog.game-sets.show', $set))
            ->assertInertia(fn (Assert $page) => $page->where('gameSet.pieces', fn ($pieces) => collect($pieces)->pluck('slot')->all() === [
                'Chapeau', 'Cape', 'Amulette', 'Anneau', 'Ceinture', 'Bottes', 'Arme', 'Bouclier',
            ]));
    }

    public function test_unknown_and_inactive_sets_are_404(): void
    {
        $user = User::factory()->create();
        $set = GameSet::where('name', 'Panoplie du Bouftou')->firstOrFail();

        $this->actingAs($user)->get(route('catalog.game-sets.show', 999999))->assertNotFound();

        $set->update(['is_active' => false]);
        $this->actingAs($user)->get(route('catalog.game-sets.show', $set))->assertNotFound();
    }

    public function test_my_sets_only_contains_my_own_sets_and_no_api_call_is_made(): void
    {
        $user = User::factory()->create();
        EquipmentSet::factory()->for(Character::factory()->for($user))->create(['name' => 'Mon stuff']);
        EquipmentSet::factory()->create(['name' => 'Pas à moi']);
        $set = GameSet::where('name', 'Panoplie du Bouftou')->firstOrFail();

        $this->actingAs($user)->get(route('catalog.game-sets.show', $set))
            ->assertInertia(fn (Assert $page) => $page->has('mySets', 1)->where('mySets.0.name', 'Mon stuff'));

        Http::assertNothingSent();
    }
}
