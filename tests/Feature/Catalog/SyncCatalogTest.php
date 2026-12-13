<?php

namespace Tests\Feature\Catalog;

use App\Actions\Catalog\SyncCatalog;
use App\Domain\Catalog\CatalogSource;
use App\Domain\Catalog\Exceptions\CatalogRateLimited;
use App\Domain\Catalog\Exceptions\CatalogSourceUnavailable;
use App\Models\CatalogItem;
use App\Models\CatalogItemEffect;
use App\Models\CatalogSync;
use App\Models\CatalogType;
use App\Models\GameSet;
use App\Models\GameSetBonus;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Sleep;
use Tests\Support\FakeCatalogSource;

class SyncCatalogTest extends CatalogTestCase
{
    public function test_full_sync_copies_items_effects_types_and_sets(): void
    {
        $this->sync();

        $equipment = FakeCatalogSource::fixture('equipment')['items'];
        $resources = FakeCatalogSource::fixture('resources')['items'];
        $effectCount = array_sum(array_map(fn ($item) => count($item['effects'] ?? []), $equipment));

        $this->assertSame(count($equipment), CatalogItem::where('category', 'equipment')->count());
        $this->assertSame(count($resources), CatalogItem::where('category', 'resource')->count());
        $this->assertSame($effectCount, CatalogItemEffect::count());
        $this->assertSame(2, GameSet::count());

        $sync = CatalogSync::firstOrFail();
        $this->assertSame('success', $sync->status);
        $this->assertSame('3.8.4.8', $sync->game_version);
        $this->assertSame(count($equipment) + count($resources), $sync->items_count);
        $this->assertSame(2, $sync->sets_count);
        $this->assertSame(4, $sync->api_calls); // version + equipment + sets + resources
        $this->assertNotNull($sync->finished_at);
    }

    public function test_items_are_mapped_to_slots_types_and_sets(): void
    {
        $this->sync();

        $slotOf = fn (string $name) => CatalogItem::where('name', $name)->firstOrFail()->slot?->slug;

        $this->assertSame('hat', $slotOf('Coiffe du Bouftou'));
        $this->assertSame('cloak', $slotOf('Cape Bouffante'));
        $this->assertSame('weapon', $slotOf('Marteau du Bouftou'));
        $this->assertSame('weapon', $slotOf('Épée de Boisaille'));
        $this->assertSame('ring', $slotOf('Anneau de Sagesse'));
        $this->assertSame('pet-mount', $slotOf('Chienchien'));
        $this->assertSame('pet-mount', $slotOf('Dragodinde à Plumes'));
        $this->assertSame('dofus', $slotOf('Dofus Pourpre'));
        $this->assertSame('dofus', $slotOf('Tacleur mineur'));
        $this->assertNull($slotOf('Signe de Lumino'), 'companions have no slot');

        $unnamed = CatalogItem::where('name', 'Test Masquer effet')->firstOrFail();
        $this->assertSame('Autre', $unnamed->type->name);
        $this->assertNull($unnamed->slot_id);

        $this->assertSame('Panoplie du Bouftou', CatalogItem::where('name', 'Coiffe du Bouftou')->firstOrFail()->gameSet?->name);
        $this->assertNull(CatalogItem::where('name', 'Chienchien')->firstOrFail()->game_set_id);
        $this->assertSame('hat', CatalogType::where('name', 'Chapeau')->firstOrFail()->slot?->slug);
    }

    public function test_effects_keep_the_range_and_an_effective_value(): void
    {
        $this->sync();

        $effects = CatalogItem::where('name', 'Épée de Boisaille')->firstOrFail()->effects->keyBy('stat_name');

        // Range 7 to 10: filters compare with the upper bound.
        $this->assertSame([7, 10, 10], [$effects['Force']->int_minimum, $effects['Force']->int_maximum, $effects['Force']->value]);
        $this->assertSame('7 à 10 Force', $effects['Force']->formatted);
        // Weapon damage lines are flagged active (never added to character stats); bonuses are not.
        $this->assertFalse($effects['Force']->is_active);
        $this->assertTrue($effects['dommages Neutre']->is_active);
        // Single value (the API sends a meaningless 0 as maximum, flagged by ignore_int_max).
        $this->assertSame([1, 0, 1], [$effects['Dommage Terre']->int_minimum, $effects['Dommage Terre']->int_maximum, $effects['Dommage Terre']->value]);
        $this->assertSame([0, 1, 2], CatalogItem::where('name', 'Épée de Boisaille')->firstOrFail()->effects->pluck('position')->all());
    }

    public function test_set_bonuses_are_stored_by_number_of_pieces(): void
    {
        $this->sync();

        $set = GameSet::where('name', 'Panoplie du Bouftou')->firstOrFail();
        $this->assertSame(8, $set->items_count);
        $this->assertSame(20, $set->level);

        $byPieces = $set->bonuses->groupBy('pieces');
        $this->assertSame([2, 3, 4, 5, 6, 7, 8], $byPieces->keys()->all(), 'a single piece has no bonus');
        $this->assertCount(3, $byPieces[2]);

        $force = $byPieces[2]->firstWhere('stat_name', 'Force');
        $this->assertSame([5, 5], [$force->int_minimum, $force->value]);
        $this->assertSame('5 Force', $force->formatted);
        $this->assertGreaterThan(0, GameSetBonus::count());
    }

    public function test_conditions_recipe_weapon_and_image_url_are_stored(): void
    {
        $this->sync();

        $badoul = CatalogItem::where('name', 'La crinière de Badoul')->firstOrFail();
        $this->assertSame('PM', $badoul->conditions['condition']['element']['name']);
        $this->assertCount(3, $badoul->recipe);
        $this->assertSame(2, $badoul->weapon['ap_cost']);
        $this->assertSame(['min' => 1, 'max' => 1], $badoul->weapon['range']);
        $this->assertTrue($badoul->is_weapon);
        $this->assertSame('la criniere de badoul', $badoul->search_name);
        $this->assertStringContainsString('-128.png', (string) $badoul->image_url, 'the SD image is preferred');

        $this->assertNull(CatalogItem::where('name', 'Coiffe du Bouftou')->firstOrFail()->conditions);
        $this->assertNull(CatalogItem::where('name', 'Coiffe du Bouftou')->firstOrFail()->weapon);
    }

    public function test_the_sync_waits_for_the_limiter_instead_of_failing(): void
    {
        Sleep::fake();
        $source = FakeCatalogSource::fromFixtures();
        $source->rateLimitedOnce = ['equipment' => 3];
        $this->app->instance(CatalogSource::class, $source);

        $sync = app(SyncCatalog::class)->handle();

        $this->assertSame('success', $sync->status);
        $this->assertSame(2, $source->calls['equipment']);
        $this->assertSame(4, $sync->api_calls);
        Sleep::assertSequence([Sleep::for(3)->seconds()]);
    }

    public function test_the_sync_gives_up_when_the_limiter_is_suspended_for_too_long(): void
    {
        Sleep::fake();
        $source = FakeCatalogSource::fromFixtures();
        $source->rateLimitedOnce = ['version' => 3600];
        $this->app->instance(CatalogSource::class, $source);

        try {
            app(SyncCatalog::class)->handle();
            $this->fail('A one-hour suspension must abort the sync.');
        } catch (CatalogRateLimited) {
            $this->assertSame('failed', CatalogSync::latest('id')->firstOrFail()->status);
            Sleep::assertNeverSlept();
        }
    }

    public function test_second_sync_of_the_same_version_only_checks_the_version(): void
    {
        $this->sync();
        $this->source->calls = array_fill_keys(array_keys($this->source->calls), 0);

        $this->sync();

        $this->assertSame(['version' => 1, 'equipment' => 0, 'sets' => 0, 'resources' => 0, 'image' => 0], $this->source->calls);
        $this->assertSame('skipped', CatalogSync::latest('id')->firstOrFail()->status);
        $this->assertSame(1, CatalogSync::latest('id')->firstOrFail()->api_calls);
    }

    public function test_forced_sync_is_idempotent(): void
    {
        $this->sync();
        $counts = [CatalogItem::count(), CatalogItemEffect::count(), GameSetBonus::count(), GameSet::count(), CatalogType::count()];

        $this->sync(force: true);

        $this->assertSame($counts, [CatalogItem::count(), CatalogItemEffect::count(), GameSetBonus::count(), GameSet::count(), CatalogType::count()]);
        $this->assertSame('success', CatalogSync::latest('id')->firstOrFail()->status);
        $this->assertSame(8, $this->source->totalCalls(), '4 calls per full sync');
    }

    public function test_a_new_game_version_updates_items_and_deactivates_removed_ones(): void
    {
        $this->sync();
        CatalogItem::where('name', 'Coiffe du Bouftou')->update(['image_path' => 'catalog/images/kept.png']);

        $equipment = array_values(array_filter(
            $this->source->equipment,
            fn ($item) => $item['name'] !== 'Chienchien',
        ));
        $equipment = array_map(fn ($item) => $item['name'] === 'Anneau de Sagesse' ? [...$item, 'level' => 11] : $item, $equipment);

        $this->source->version = '3.8.5.0';
        $this->source->equipment = $equipment;
        $this->source->sets = array_values(array_filter($this->source->sets, fn ($set) => $set['name'] !== 'Panoplie en Mousse'));

        $this->sync();

        $this->assertFalse(CatalogItem::where('name', 'Chienchien')->firstOrFail()->is_active);
        $this->assertTrue(CatalogItem::where('name', 'Coiffe du Bouftou')->firstOrFail()->is_active);
        $this->assertSame(11, CatalogItem::where('name', 'Anneau de Sagesse')->firstOrFail()->level);
        $this->assertSame('3.8.5.0', CatalogItem::where('name', 'Anneau de Sagesse')->firstOrFail()->synced_version);
        $this->assertFalse(GameSet::where('name', 'Panoplie en Mousse')->firstOrFail()->is_active);
        $this->assertTrue(GameSet::where('name', 'Panoplie du Bouftou')->firstOrFail()->is_active);
        $this->assertSame('catalog/images/kept.png', CatalogItem::where('name', 'Coiffe du Bouftou')->firstOrFail()->image_path, 'a downloaded image survives a sync');
    }

    public function test_a_failed_sync_keeps_the_previous_data_and_logs_the_error(): void
    {
        $this->sync();
        $items = CatalogItem::count();
        $effects = CatalogItemEffect::count();

        $this->source->version = '3.9.0.0';
        $this->source->failing = ['sets'];

        try {
            $this->sync();
            $this->fail('The source failure must be rethrown.');
        } catch (CatalogSourceUnavailable $e) {
            $this->assertStringContainsString('sets', $e->getMessage());
        }

        $this->assertSame($items, CatalogItem::count());
        $this->assertSame($effects, CatalogItemEffect::count());
        $this->assertSame(0, CatalogItem::where('is_active', false)->count());

        $failed = CatalogSync::latest('id')->firstOrFail();
        $this->assertSame('failed', $failed->status);
        $this->assertStringContainsString('fake sets failure', (string) $failed->error);
        $this->assertSame('3.9.0.0', $failed->game_version);

        // The failure does not count as the last good version: the next run starts over.
        $this->source->failing = [];
        $this->sync();
        $this->assertSame('success', CatalogSync::latest('id')->firstOrFail()->status);
        $this->assertSame('3.9.0.0', CatalogItem::where('name', 'Coiffe du Bouftou')->firstOrFail()->synced_version);
    }

    public function test_a_failure_inside_the_transaction_rolls_everything_back(): void
    {
        $this->sync();
        $this->source->version = '3.9.1.0';
        // A malformed effect (no int_maximum) blows up after the sets and types were already written.
        $this->source->equipment[3]['effects'] = [['type' => ['id' => 1, 'name' => 'Force'], 'int_minimum' => 1]];

        try {
            app(SyncCatalog::class)->handle();
            $this->fail('The malformed payload must fail the sync.');
        } catch (\Throwable) {
            // expected
        }

        $this->assertSame('3.8.4.8', GameSet::where('name', 'Panoplie du Bouftou')->firstOrFail()->synced_version);
        $this->assertSame('3.8.4.8', CatalogItem::where('name', 'Cape Bouffante')->firstOrFail()->synced_version);
        $this->assertSame('failed', CatalogSync::latest('id')->firstOrFail()->status);
    }

    public function test_the_command_reports_success_skip_and_failure(): void
    {
        $this->artisan('catalog:sync')
            ->expectsOutputToContain('Catalogue synchronisé : version 3.8.4.8')
            ->assertExitCode(0);

        $this->artisan('catalog:sync')
            ->expectsOutputToContain('Catalogue déjà à jour')
            ->assertExitCode(0);

        $this->artisan('catalog:sync --force')
            ->expectsOutputToContain('Catalogue synchronisé')
            ->assertExitCode(0);

        $this->source->version = '9.9.9.9';
        $this->source->failing = ['equipment'];
        $this->artisan('catalog:sync')
            ->expectsOutputToContain('Échec de la synchronisation')
            ->assertExitCode(1);
    }

    public function test_the_sync_is_scheduled_daily(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains((string) $event->command, 'catalog:sync'));

        $this->assertNotNull($event);
        $this->assertSame('0 5 * * *', $event->expression);
        $this->assertTrue($event->withoutOverlapping);
    }
}
