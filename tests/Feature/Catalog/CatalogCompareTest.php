<?php

namespace Tests\Feature\Catalog;

use App\Models\CatalogItem;
use App\Models\Character;
use App\Models\EquipmentSet;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

class CatalogCompareTest extends CatalogTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->sync();
        Http::preventStrayRequests();
    }

    private function id(string $name): int
    {
        return CatalogItem::where('name', $name)->firstOrFail()->id;
    }

    /** @param  list<int|string>  $ids */
    private function compare(array $ids, ?User $user = null)
    {
        return $this->actingAs($user ?? User::factory()->create())->get(route('catalog.compare', ['ids' => $ids]));
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('catalog.compare', ['ids' => [1, 2]]))->assertRedirect(route('login'));
        $this->get(route('catalog.game-sets.show', 1))->assertRedirect(route('login'));
    }

    public function test_items_keep_the_order_of_the_ids_and_expose_the_contract(): void
    {
        $ids = [$this->id('Amulette du Bouftou'), $this->id('Coiffe du Bouftou')];

        $this->compare($ids)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('catalog/compare')
            ->has('items', 2)
            ->has('items.0', fn (Assert $row) => $row->hasAll(['id', 'name', 'level', 'type', 'slot', 'imageUrl', 'setName']))
            ->where('items.0.name', 'Amulette du Bouftou')
            ->where('items.1.name', 'Coiffe du Bouftou')
            ->where('items.0.setName', 'Panoplie du Bouftou')
            ->where('levels', [20, 20])
            ->has('rows')
            ->where('weapon', [])
            ->has('mySets'));
    }

    public function test_rows_are_the_union_of_stats_with_the_best_indexes(): void
    {
        $ids = [$this->id('Coiffe du Bouftou'), $this->id('Amulette du Bouftou'), $this->id('Cape Bouffante')];

        $this->compare($ids)->assertInertia(fn (Assert $page) => $page
            ->where('rows', function ($rows) {
                $rows = collect($rows)->keyBy('stat');
                $force = $rows['Force'];
                $vitality = $rows['Vitalité'];

                return $force['values'][0]['value'] === 20
                    && $force['values'][1]['value'] === 15
                    && $force['values'][2] === null
                    && $force['bestIndexes'] === [0]
                    && $vitality['values'][0] === null
                    && $vitality['bestIndexes'] === [2]
                    && $rows['Initiative']['bestIndexes'] === []
                    && isset($force['values'][0]['formatted']);
            }));
    }

    public function test_weapon_rows_appear_when_an_item_is_a_weapon(): void
    {
        $ids = [$this->id('Marteau du Bouftou'), $this->id('Épée de Boisaille'), $this->id('Coiffe du Bouftou')];

        $this->compare($ids)->assertInertia(fn (Assert $page) => $page
            ->where('weapon', function ($rows) {
                $labels = collect($rows)->pluck('label')->all();
                $ap = collect($rows)->firstWhere('label', 'Coût en PA');

                return in_array('Coût en PA', $labels, true)
                    && count($ap['values']) === 3
                    && $ap['values'][2] === null
                    && $ap['values'][0] !== null;
            }));
    }

    public function test_duplicate_ids_are_collapsed(): void
    {
        $a = $this->id('Coiffe du Bouftou');
        $b = $this->id('Cape Bouffante');

        $this->compare([$a, $b, $a])->assertOk()->assertInertia(fn (Assert $page) => $page->has('items', 2));
    }

    public function test_unknown_and_inactive_items_are_ignored_but_two_valid_items_still_compare(): void
    {
        $a = $this->id('Coiffe du Bouftou');
        $b = $this->id('Cape Bouffante');
        $inactive = CatalogItem::where('name', 'Amulette du Bouftou')->firstOrFail();
        $inactive->update(['is_active' => false]);

        $this->compare([$a, 999999, $inactive->id, $b])->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('items', 2));
    }

    public function test_fewer_than_two_valid_items_redirects_to_the_catalogue_with_an_error(): void
    {
        $a = $this->id('Coiffe du Bouftou');

        foreach ([[], [$a], [$a, 999999], [$a, $a]] as $ids) {
            $this->compare($ids)->assertRedirect(route('catalog.index'));
        }

        $this->compare([$a])->assertSessionHas('inertia.flash_data.toast.type', 'error');
    }

    public function test_more_than_four_items_redirects_to_the_catalogue(): void
    {
        $ids = CatalogItem::where('category', 'equipment')->limit(5)->pluck('id')->all();

        $this->assertCount(5, $ids);
        $this->compare($ids)->assertRedirect(route('catalog.index'));
        $this->compare(array_slice($ids, 0, 4))->assertOk();
    }

    public function test_non_numeric_ids_are_ignored(): void
    {
        $a = $this->id('Coiffe du Bouftou');
        $b = $this->id('Cape Bouffante');

        $this->compare([$a, 'abc', $b])->assertOk()->assertInertia(fn (Assert $page) => $page->has('items', 2));
    }

    public function test_compare_never_calls_the_external_api(): void
    {
        $this->compare([$this->id('Coiffe du Bouftou'), $this->id('Cape Bouffante')])->assertOk();

        Http::assertNothingSent();
    }

    public function test_my_sets_only_contains_my_own_sets(): void
    {
        $user = User::factory()->create();
        EquipmentSet::factory()->for(Character::factory()->for($user))->create(['name' => 'Mon stuff']);
        EquipmentSet::factory()->create(['name' => 'Pas à moi']);

        $this->compare([$this->id('Coiffe du Bouftou'), $this->id('Cape Bouffante')], $user)
            ->assertInertia(fn (Assert $page) => $page->has('mySets', 1)->where('mySets.0.name', 'Mon stuff'));
    }
}
