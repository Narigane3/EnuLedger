<?php

namespace Tests\Feature\Stats;

use App\Domain\Sets\ItemStatus;
use App\Models\SetCharacteristic;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

class SetStatsPageTest extends StatsTestCase
{
    public function test_guests_are_redirected_and_other_users_are_refused(): void
    {
        $set = $this->makeSet();

        $this->get(route('sets.stats.show', $set))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('sets.stats.show', $set))->assertForbidden();
    }

    public function test_the_stats_page_exposes_the_contract(): void
    {
        $user = User::factory()->create();
        $set = $this->makeSet($user);
        $this->linkItem($set, 'hat', 'Coiffe', 50, [['Force', 7, 10], ['Vitalité', 30]]);
        $set->characteristics()->create(['stat' => 'Force', 'source' => 'base', 'value' => 100]);

        $this->actingAs($user)->get(route('sets.stats.show', $set))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('sets/stats')
                ->has('character.name')
                ->where('set.id', $set->id)
                ->has('set', fn (Assert $s) => $s
                    ->hasAll(['id', 'name', 'notes', 'characterId', 'targetLevel', 'levelMode', 'manualLevel', 'statsView', 'valueMode'])
                    ->where('levelMode', 'computed')
                    ->where('statsView', 'planned')
                    ->where('valueMode', 'max')
                    ->etc())
                ->where('stats.view', 'planned')
                ->where('stats.valueMode', 'max')
                ->where('stats.level.required', 50)
                ->has('stats.totals')
                ->has('stats.panoplies')
                ->has('stats.constraints')
                ->where('characteristics', [['stat' => 'Force', 'source' => 'base', 'value' => 100]])
                ->has('snapshots')
                ->has('statOptions.groups', fn (Assert $g) => $g->hasAll(['characteristics', 'combat', 'damage', 'resistance']))
                ->has('ledger.netCost'));
    }

    public function test_the_totals_follow_the_view_and_value_mode_overrides_without_saving_them(): void
    {
        $user = User::factory()->create();
        $set = $this->makeSet($user);
        $this->linkItem($set, 'hat', 'Coiffe', 50, [['Force', 7, 10]], ItemStatus::Equipped);
        $this->linkItem($set, 'cloak', 'Cape', 50, [['Force', 20]], ItemStatus::ToBuy);

        $force = fn (Assert $page, int $expected) => $page->where('stats.totals', fn ($totals) => collect($totals)->firstWhere('stat', 'Force')['total'] === $expected);

        $this->actingAs($user)->get(route('sets.stats.show', $set))
            ->assertInertia(fn (Assert $page) => $force($page, 30));
        $this->actingAs($user)->get(route('sets.stats.show', [$set, 'view' => 'actual']))
            ->assertInertia(fn (Assert $page) => $force($page->where('stats.view', 'actual'), 10));
        $this->actingAs($user)->get(route('sets.stats.show', [$set, 'value_mode' => 'min']))
            ->assertInertia(fn (Assert $page) => $force($page->where('stats.valueMode', 'min'), 27));

        $this->assertSame('planned', $set->fresh()->stats_view);
        $this->assertSame('max', $set->fresh()->value_mode);
    }

    public function test_active_effects_and_sold_items_are_ignored(): void
    {
        $user = User::factory()->create();
        $set = $this->makeSet($user);
        $this->linkItem($set, 'weapon', 'Épée', 30, [['dommages Neutre', 8, 10, true], ['Force', 5]]);
        $this->linkItem($set, 'hat', 'Coiffe vendue', 30, [['Force', 99]], ItemStatus::Sold);

        $this->actingAs($user)->get(route('sets.stats.show', $set))
            ->assertInertia(fn (Assert $page) => $page->where('stats.totals', function ($totals) {
                $by = collect($totals)->keyBy('stat');

                return $by['Force']['total'] === 5 && ! $by->has('dommages Neutre');
            }));
    }

    public function test_unlinked_lines_are_counted_apart(): void
    {
        $user = User::factory()->create();
        $set = $this->makeSet($user);
        $set->items()->where('position', 1)->orderBy('id')->first()->update(['name' => 'Anneau perso', 'status' => ItemStatus::Bought]);

        $this->actingAs($user)->get(route('sets.stats.show', $set))
            ->assertInertia(fn (Assert $page) => $page->where('stats.unlinkedCount', 1));
    }

    public function test_panoplie_bonuses_are_added_by_tier(): void
    {
        $user = User::factory()->create();
        $set = $this->makeSet($user);
        $gameSet = $this->makeGameSet('Panoplie test', [2 => ['Vitalité', 50], 3 => ['Vitalité', 120]]);
        $this->linkItem($set, 'hat', 'Coiffe de la panoplie', 20, [], gameSet: $gameSet);
        $this->linkItem($set, 'cloak', 'Cape de la panoplie', 20, [], gameSet: $gameSet);

        $this->actingAs($user)->get(route('sets.stats.show', $set))
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.panoplies.0.owned', 2)
                ->where('stats.panoplies.0.activeTier', 2)
                ->where('stats.panoplies.0.nextTier', 3)
                ->where('stats.totals', fn ($totals) => collect($totals)->firstWhere('stat', 'Vitalité')['panoplies'] === 50));
    }

    public function test_the_stats_page_query_count_does_not_grow_with_the_lines(): void
    {
        $user = User::factory()->create();
        $set = $this->makeSet($user);
        $this->linkItem($set, 'hat', 'Coiffe', 20, [['Force', 5]]);

        $count = function () use ($user, $set): int {
            $this->actingAs($user);
            \DB::flushQueryLog();
            \DB::enableQueryLog();
            $this->get(route('sets.stats.show', $set))->assertOk();

            return count(\DB::getQueryLog());
        };

        $count(); // warm-up: the first request also loads the user's roles (shared isAdmin prop) once
        $few = $count();

        foreach (['cloak', 'amulet', 'belt', 'boots', 'weapon', 'shield'] as $slot) {
            $this->linkItem($set, $slot, "Item $slot", 30, [['Force', 5], ['Vitalité', 20], ['Sagesse', 3]]);
        }
        $this->linkItem($set, 'ring', 'Anneau 1', 30, [['Agilité', 5]]);
        $this->linkItem($set, 'ring', 'Anneau 2', 30, [['Agilité', 6]]);

        $this->assertSame($few, $count());
    }

    public function test_the_stat_totals_include_the_typed_characteristics(): void
    {
        $user = User::factory()->create();
        $set = $this->makeSet($user);

        $this->actingAs($user)->put(route('sets.characteristics.update', $set), [
            'characteristics' => [
                ['stat' => 'Vitalité', 'source' => 'base', 'value' => 800],
                ['stat' => 'Force', 'source' => 'scroll', 'value' => 100],
            ],
        ])->assertRedirect();

        $this->get(route('sets.stats.show', $set))
            ->assertInertia(fn (Assert $page) => $page->where('stats.totals', function ($totals) {
                $by = collect($totals)->keyBy('stat');

                return $by['Vitalité']['base'] === 800 && $by['Force']['scroll'] === 100;
            }));

        $this->assertSame(2, SetCharacteristic::count());
    }
}
