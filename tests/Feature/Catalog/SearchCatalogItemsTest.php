<?php

namespace Tests\Feature\Catalog;

use App\Actions\Catalog\GetCatalogFilterOptions;
use App\Actions\Catalog\SearchCatalogItems;
use App\Domain\Catalog\CatalogPayloadMapper;
use App\Domain\Catalog\CatalogSearchCriteria;
use App\Models\CatalogItem;
use App\Models\CatalogType;
use App\Models\GameSet;
use Illuminate\Support\Facades\Cache;
use Tests\Support\FakeCatalogSource;

class SearchCatalogItemsTest extends CatalogTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->sync();
    }

    /** @return list<string> */
    private function names(CatalogSearchCriteria $criteria): array
    {
        return app(SearchCatalogItems::class)->handle($criteria)->getCollection()->pluck('name')->all();
    }

    public function test_search_ignores_accents_and_case(): void
    {
        $this->assertSame(['La crinière de Badoul'], $this->names(new CatalogSearchCriteria(query: 'criniere')));
        $this->assertSame(['La crinière de Badoul'], $this->names(new CatalogSearchCriteria(query: 'CRINIÈRE')));
        $this->assertSame(['Épée de Boisaille'], $this->names(new CatalogSearchCriteria(query: 'epee')));
    }

    public function test_every_word_must_match_in_any_order(): void
    {
        $this->assertSame(['La crinière de Badoul'], $this->names(new CatalogSearchCriteria(query: 'badoul criniere')));
        $this->assertSame([], $this->names(new CatalogSearchCriteria(query: 'badoul bouftou')));
        $this->assertContains('Marteau du Bouftou', $this->names(new CatalogSearchCriteria(query: 'bouftou marteau')));
    }

    public function test_like_wildcards_are_escaped(): void
    {
        $this->assertSame([], $this->names(new CatalogSearchCriteria(query: '100%')));
        $this->assertSame([], $this->names(new CatalogSearchCriteria(query: '_')));
    }

    public function test_resources_and_inactive_items_are_never_returned(): void
    {
        $this->assertSame([], $this->names(new CatalogSearchCriteria(query: 'plume de tofu')));

        $total = app(SearchCatalogItems::class)->handle(new CatalogSearchCriteria)->total();
        CatalogItem::where('name', 'Chienchien')->update(['is_active' => false]);

        $this->assertSame($total - 1, app(SearchCatalogItems::class)->handle(new CatalogSearchCriteria)->total());
        $this->assertNotContains('Chienchien', $this->names(new CatalogSearchCriteria));
    }

    public function test_level_range(): void
    {
        $this->assertEqualsCanonicalizing(['La Baguette des Limbes', 'Dofus Pourpre'], $this->names(new CatalogSearchCriteria(levelMin: 100)));

        $low = $this->names(new CatalogSearchCriteria(levelMax: 8));
        $this->assertContains('Épée de Boisaille', $low);
        $this->assertContains('Chienchien', $low);
        $this->assertNotContains('Cape Bouffante', $low);

        $this->assertSame(['Cape du Tofu Fou'], $this->names(new CatalogSearchCriteria(levelMin: 36, levelMax: 36)));
    }

    public function test_slot_type_and_set_filters(): void
    {
        $this->assertEqualsCanonicalizing(['Anneau de Bouze le Clerc', 'Anneau de Sagesse'], $this->names(new CatalogSearchCriteria(slot: 'ring')));
        $this->assertEqualsCanonicalizing(['Dofus Pourpre', 'Tacleur mineur', 'Obstructeur mineur'], $this->names(new CatalogSearchCriteria(slot: 'dofus')));
        $this->assertEqualsCanonicalizing(
            ['Épée de Boisaille', 'Marteau du Bouftou', 'La crinière de Badoul', 'La Baguette des Limbes', 'Dagues Fourbesques', 'Cruelle Pelle-Truelle'],
            $this->names(new CatalogSearchCriteria(slot: 'weapon')),
        );

        $capeType = CatalogType::where('name', 'Cape')->firstOrFail();
        $this->assertEqualsCanonicalizing(['Cape Bouffante', 'Cape du Tofu Fou'], $this->names(new CatalogSearchCriteria(typeId: $capeType->id)));

        $bouftou = GameSet::where('name', 'Panoplie du Bouftou')->firstOrFail();
        $this->assertCount(8, $this->names(new CatalogSearchCriteria(setId: $bouftou->id)));
        $this->assertSame(['Bouclier en Mousse'], $this->names(new CatalogSearchCriteria(setId: GameSet::where('name', 'Panoplie en Mousse')->firstOrFail()->id)));

        $this->assertSame(['Coiffe du Bouftou'], $this->names(new CatalogSearchCriteria(slot: 'hat', setId: $bouftou->id)));
    }

    public function test_stat_filter_uses_the_effective_value(): void
    {
        $expected = collect(FakeCatalogSource::fixture('equipment')['items'])
            ->filter(fn ($item) => collect($item['effects'] ?? [])->contains(
                fn ($effect) => $effect['type']['name'] === 'Agilité' && CatalogPayloadMapper::effectiveValue($effect) >= 60,
            ))
            ->pluck('name')->all();

        $this->assertNotEmpty($expected);
        $this->assertEqualsCanonicalizing($expected, $this->names(new CatalogSearchCriteria(stats: [['stat' => 'Agilité', 'min' => 60]])));
        $this->assertEqualsCanonicalizing(['Cape du Tofu Fou', 'Dagues Fourbesques', 'Cruelle Pelle-Truelle'], $expected);

        // A single-value effect (1 Dommage Terre) is compared by that value, not by its meaningless 0 maximum.
        $this->assertContains('Épée de Boisaille', $this->names(new CatalogSearchCriteria(stats: [['stat' => 'Dommage Terre', 'min' => 1]])));
        $this->assertNotContains('Épée de Boisaille', $this->names(new CatalogSearchCriteria(stats: [['stat' => 'Dommage Terre', 'min' => 2]])));

        $this->assertSame([], $this->names(new CatalogSearchCriteria(stats: [['stat' => 'Stat inconnue', 'min' => 0]])));
    }

    public function test_stat_filters_combine_with_and_with_other_filters(): void
    {
        $this->assertSame(['Dagues Fourbesques'], $this->names(new CatalogSearchCriteria(
            levelMin: 60,
            stats: [['stat' => 'Agilité', 'min' => 60]],
        )));

        $this->assertSame([], $this->names(new CatalogSearchCriteria(stats: [
            ['stat' => 'Agilité', 'min' => 60],
            ['stat' => 'Sagesse', 'min' => 1000],
        ])));
    }

    public function test_sorts(): void
    {
        $this->assertSame(
            ['Amulette du Bouftou', 'Amulette du Hibou', 'Anneau de Bouze le Clerc'],
            array_slice($this->names(new CatalogSearchCriteria(sort: 'name')), 0, 3),
        );

        $up = app(SearchCatalogItems::class)->handle(new CatalogSearchCriteria(sort: 'level_asc', perPage: 100))->getCollection()->pluck('level')->all();
        $down = app(SearchCatalogItems::class)->handle(new CatalogSearchCriteria(sort: 'level_desc', perPage: 100))->getCollection()->pluck('level')->all();

        $sortedUp = $up;
        sort($sortedUp);
        $this->assertSame($sortedUp, $up);
        $this->assertSame(array_reverse($sortedUp), $down);
        $this->assertSame(110, $down[0]);
        $this->assertSame(1, $up[0]);
    }

    public function test_relevance_puts_exact_names_before_prefixes_before_the_rest(): void
    {
        CatalogItem::query()->delete();
        foreach (['Grande Cape', 'Cape du Tofu', 'Cape', 'Une cape de rien'] as $i => $name) {
            CatalogItem::factory()->create(['name' => $name, 'search_name' => strtolower($name), 'ankama_id' => 900 + $i]);
        }

        $this->assertSame(
            ['Cape', 'Cape du Tofu', 'Grande Cape', 'Une cape de rien'],
            $this->names(new CatalogSearchCriteria(query: 'cape')),
        );
    }

    public function test_pagination(): void
    {
        $page1 = app(SearchCatalogItems::class)->handle(new CatalogSearchCriteria(perPage: 10, page: 1));
        $page3 = app(SearchCatalogItems::class)->handle(new CatalogSearchCriteria(perPage: 10, page: 3));

        $this->assertSame(25, $page1->total());
        $this->assertSame(3, $page1->lastPage());
        $this->assertCount(10, $page1);
        $this->assertCount(5, $page3);
        $this->assertSame(21, $page3->firstItem());
        $this->assertSame(CatalogSearchCriteria::PER_PAGE, (new CatalogSearchCriteria)->perPage);
    }

    public function test_results_carry_what_the_list_needs(): void
    {
        $item = app(SearchCatalogItems::class)->handle(new CatalogSearchCriteria(query: 'coiffe'))->getCollection()->firstOrFail();

        $this->assertSame('Chapeau', $item->type?->name);
        $this->assertSame('hat', $item->slot?->slug);
        $this->assertSame('Panoplie du Bouftou', $item->gameSet?->name);
        $this->assertCount(2, $item->effects);
    }

    public function test_filter_options_are_cached_per_sync(): void
    {
        $options = app(GetCatalogFilterOptions::class)->handle();

        $this->assertContains(['slug' => 'hat', 'name' => 'Chapeau'], $options['slots']);
        $this->assertNotContains('resource', array_column($options['types'], 'name'));
        $this->assertContains('Agilité', $options['stats']);
        $this->assertSame(['relevance', 'name', 'level_asc', 'level_desc'], array_column($options['sorts'], 'value'));
        $this->assertSame('Vitalité', collect($options['stats'])->first(fn ($stat) => $stat === 'Vitalité'), 'stats come ordered by usage');
        $this->assertTrue(Cache::has('catalog.options.1'));

        // A new successful sync changes the cache key, so the options are rebuilt.
        $this->source->version = '4.0.0.0';
        $this->sync();
        app(GetCatalogFilterOptions::class)->handle();
        $this->assertTrue(Cache::has('catalog.options.2'));
    }

    public function test_set_autocomplete_is_limited_and_accent_insensitive(): void
    {
        $this->assertSame(['Panoplie du Bouftou'], array_column(app(GetCatalogFilterOptions::class)->sets('bouftou'), 'name'));
        $this->assertCount(2, app(GetCatalogFilterOptions::class)->sets('panoplie'));
        $this->assertSame([], app(GetCatalogFilterOptions::class)->sets('zzz'));
    }
}
