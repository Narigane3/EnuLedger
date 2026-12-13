<?php

namespace Tests\Feature\Catalog;

use App\Jobs\DownloadCatalogImage;
use App\Models\CatalogItem;
use App\Models\GameSet;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

class CatalogPagesTest extends CatalogTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->sync();
        Http::preventStrayRequests();
    }

    private function item(string $name): CatalogItem
    {
        return CatalogItem::where('name', $name)->firstOrFail();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $item = $this->item('Cape Bouffante');

        $this->get(route('catalog.index'))->assertRedirect(route('login'));
        $this->get(route('catalog.show', $item))->assertRedirect(route('login'));
        $this->get(route('catalog.image', $item))->assertRedirect(route('login'));
        $this->getJson(route('catalog.sets'))->assertUnauthorized();
    }

    public function test_index_props_follow_the_contract(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('catalog.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('catalog/index')
                ->where('filters', [
                    'q' => null, 'level_min' => null, 'level_max' => null, 'slot' => null,
                    'type' => null, 'set' => null, 'stats' => [], 'sort' => 'relevance', 'for_set' => null,
                ])
                ->where('items.current_page', 1)
                ->where('items.last_page', 2)
                ->where('items.total', 25)
                ->where('items.per_page', 24)
                ->where('items.from', 1)
                ->where('items.to', 24)
                ->has('items.data', 24)
                ->has('items.data.0', fn (Assert $row) => $row
                    ->hasAll(['id', 'name', 'level', 'type', 'slot', 'setName', 'imageUrl', 'effects', 'inTargetSet']))
                ->has('options', fn (Assert $options) => $options
                    ->has('slots')->has('types')->has('stats')->has('sorts'))
                ->where('selectedSet', null));
    }

    public function test_index_applies_and_echoes_the_filters(): void
    {
        $bouftou = GameSet::where('name', 'Panoplie du Bouftou')->firstOrFail();

        $this->actingAs(User::factory()->create())
            ->get(route('catalog.index', [
                'q' => 'bouftou', 'level_min' => 10, 'slot' => 'hat', 'set' => $bouftou->id,
                'sort' => 'level_desc', 'stats' => [['stat' => 'Force', 'min' => 10]],
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.q', 'bouftou')
                ->where('filters.level_min', 10)
                ->where('filters.slot', 'hat')
                ->where('filters.set', $bouftou->id)
                ->where('filters.sort', 'level_desc')
                ->where('filters.stats', [['stat' => 'Force', 'min' => 10]])
                ->where('selectedSet', ['id' => $bouftou->id, 'name' => 'Panoplie du Bouftou'])
                ->has('items.data', 1)
                ->where('items.data.0.name', 'Coiffe du Bouftou')
                ->where('items.data.0.type', 'Chapeau')
                ->where('items.data.0.slot', 'Chapeau')
                ->where('items.data.0.setName', 'Panoplie du Bouftou')
                ->where('items.data.0.imageUrl', route('catalog.image', $this->item('Coiffe du Bouftou'), false))
                ->where('items.data.0.effects', ['16 à 20 Force', '16 à 20 Intelligence']));
    }

    public function test_index_is_lenient_with_bad_query_values(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/catalog?sort=nonsense&level_min=abc&page=-4&stats[0][stat]=&stats[1]=oops')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.sort', 'relevance')
                ->where('filters.level_min', null)
                ->where('filters.stats', [])
                ->where('items.current_page', 1));
    }

    public function test_show_props_follow_the_contract(): void
    {
        $item = $this->item('La Baguette des Limbes');

        $this->actingAs(User::factory()->create())
            ->get(route('catalog.show', $item))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('catalog/show')
                ->where('item.id', $item->id)
                ->where('item.name', 'La Baguette des Limbes')
                ->where('item.level', 105)
                ->where('item.category', 'equipment')
                ->where('item.type', 'Baguette')
                ->where('item.slot', 'Arme')
                ->where('item.imageUrl', route('catalog.image', $item, false))
                ->where('item.conditionsText', '(PA < 12 et PM < 6) et Sagesse > 99')
                ->has('item.effects', 7)
                ->has('item.effects.0', fn (Assert $effect) => $effect->hasAll(['stat', 'formatted', 'min', 'max']))
                ->has('item.weapon', fn (Assert $weapon) => $weapon
                    ->hasAll(['apCost', 'range', 'criticalHitProbability', 'criticalHitBonus', 'maxCastPerTurn', 'isWeapon'])
                    ->where('isWeapon', true)
                    ->has('range', fn (Assert $range) => $range->hasAll(['min', 'max'])))
                ->has('item.recipe', 7, fn (Assert $line) => $line->hasAll(['name', 'quantity', 'catalogItemId']))
                ->where('item.set', null)
                ->has('item.description')
                ->has('item.pods'));
    }

    public function test_show_resolves_recipe_ingredients_to_resources(): void
    {
        $item = $this->item('Coiffe du Bouftou');

        $this->actingAs(User::factory()->create())
            ->get(route('catalog.show', $item))
            ->assertInertia(fn (Assert $page) => $page
                ->where('item.recipe.0.quantity', 3)
                ->where('item.recipe.0.name', CatalogItem::where('category', 'resource')->where('ankama_id', 383)->firstOrFail()->name)
                ->where('item.recipe.0.catalogItemId', CatalogItem::where('category', 'resource')->where('ankama_id', 383)->firstOrFail()->id)
                ->where('item.conditionsText', null)
                ->where('item.weapon', null));
    }

    public function test_show_lists_the_set_pieces_and_bonuses(): void
    {
        $item = $this->item('Coiffe du Bouftou');
        $set = $item->gameSet;

        $this->actingAs(User::factory()->create())
            ->get(route('catalog.show', $item))
            ->assertInertia(fn (Assert $page) => $page
                ->where('item.set.id', $set->id)
                ->where('item.set.name', 'Panoplie du Bouftou')
                ->where('item.set.level', 20)
                ->where('item.set.itemsCount', 8)
                ->has('item.set.pieces', 8)
                ->has('item.set.pieces.0', fn (Assert $piece) => $piece->hasAll(['id', 'name', 'level', 'imageUrl']))
                ->has('item.set.bonuses', 7)
                ->where('item.set.bonuses.0.pieces', 2)
                ->where('item.set.bonuses.0.effects', ['5 Force', '5 Intelligence', '5 Vitalité'])
                ->where('item.set.bonuses.6.pieces', 8));
    }

    public function test_show_works_for_a_resource_and_hides_inactive_or_unknown_items(): void
    {
        $user = User::factory()->create();
        $resource = CatalogItem::where('category', 'resource')->firstOrFail();

        $this->actingAs($user)->get(route('catalog.show', $resource))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('item.category', 'resource')->where('item.recipe', []));

        $this->actingAs($user)->get('/catalog/999999')->assertNotFound();

        $gone = $this->item('Chienchien');
        $gone->update(['is_active' => false]);
        $this->actingAs($user)->get(route('catalog.show', $gone))->assertNotFound();
    }

    public function test_set_autocomplete_endpoint(): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson(route('catalog.sets', ['q' => 'mousse']))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.name', 'Panoplie en Mousse');
    }

    public function test_image_is_served_from_the_local_disk_with_a_long_cache(): void
    {
        Storage::fake('local');
        Queue::fake();
        $item = $this->item('Cape Bouffante');
        Storage::disk('local')->put('catalog/images/cape.png', 'png-bytes');
        $item->update(['image_path' => 'catalog/images/cape.png']);

        $response = $this->actingAs(User::factory()->create())->get(route('catalog.image', $item));

        $response->assertOk();
        $this->assertStringContainsString('public', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('max-age=604800', (string) $response->headers->get('Cache-Control'));
        Queue::assertNothingPushed();
        Http::assertNothingSent();
    }

    public function test_missing_image_queues_one_download_and_redirects_to_the_placeholder_without_any_api_call(): void
    {
        Storage::fake('local');
        Queue::fake();
        $item = $this->item('Cape Bouffante');
        $this->assertNotNull($item->image_url);
        $this->assertNull($item->image_path);

        $response = $this->actingAs(User::factory()->create())->get(route('catalog.image', $item));

        $response->assertRedirect(config('catalog.images.placeholder'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        Queue::assertPushed(DownloadCatalogImage::class, fn (DownloadCatalogImage $job) => $job->catalogItemId === $item->id);
        Http::assertNothingSent();
        $this->assertSame(0, $this->source->calls['image'], 'the request never reaches the catalogue source');
    }

    public function test_stale_image_path_requeues_the_download(): void
    {
        Storage::fake('local');
        Queue::fake();
        $item = $this->item('Cape Bouffante');
        $item->update(['image_path' => 'catalog/images/vanished.png']);

        $this->actingAs(User::factory()->create())
            ->get(route('catalog.image', $item))
            ->assertRedirect(config('catalog.images.placeholder'));

        Queue::assertPushed(DownloadCatalogImage::class, 1);
    }

    public function test_item_without_a_remote_image_gets_the_placeholder_and_no_job(): void
    {
        Storage::fake('local');
        Queue::fake();
        $item = $this->item('Cape Bouffante');
        $item->update(['image_url' => null]);

        $this->actingAs(User::factory()->create())
            ->get(route('catalog.image', $item))
            ->assertRedirect(config('catalog.images.placeholder'));

        Queue::assertNothingPushed();
    }
}
