<?php

namespace Tests\Feature\Stats;

use App\Models\SetCharacteristic;
use App\Models\User;

class SetStatsSettingsTest extends StatsTestCase
{
    public function test_settings_are_saved_partially(): void
    {
        $user = User::factory()->create();
        $set = $this->makeSet($user);

        $this->actingAs($user)->patch(route('sets.stats-settings.update', $set), [
            'target_level' => 150,
            'stats_view' => 'actual',
            'value_mode' => 'avg',
        ])->assertRedirect();

        $set->refresh();
        $this->assertSame([150, 'actual', 'avg', 'computed'], [$set->target_level, $set->stats_view, $set->value_mode, $set->level_mode]);

        $this->patch(route('sets.stats-settings.update', $set), ['target_level' => null])->assertRedirect();
        $this->assertNull($set->fresh()->target_level);
        $this->assertSame('actual', $set->fresh()->stats_view);
    }

    public function test_levels_are_clamped_between_1_and_200(): void
    {
        $user = User::factory()->create();
        $set = $this->makeSet($user);

        $this->actingAs($user)->patch(route('sets.stats-settings.update', $set), ['target_level' => 999, 'level_mode' => 'manual', 'manual_level' => 0]);

        $this->assertSame([200, 1], [$set->fresh()->target_level, $set->fresh()->manual_level]);
    }

    public function test_the_manual_level_mode_needs_a_level(): void
    {
        $user = User::factory()->create();
        $set = $this->makeSet($user);

        $this->actingAs($user)->patch(route('sets.stats-settings.update', $set), ['level_mode' => 'manual'])
            ->assertSessionHasErrors('manual_level');
        $this->assertSame('computed', $set->fresh()->level_mode);

        $this->patch(route('sets.stats-settings.update', $set), ['level_mode' => 'manual', 'manual_level' => 120])
            ->assertSessionHasNoErrors();
        $this->assertSame(['manual', 120], [$set->fresh()->level_mode, $set->fresh()->manual_level]);
    }

    public function test_settings_are_validated(): void
    {
        $user = User::factory()->create();
        $set = $this->makeSet($user);

        $this->actingAs($user)->patch(route('sets.stats-settings.update', $set), [
            'stats_view' => 'nope', 'value_mode' => 'median', 'level_mode' => 'x', 'target_level' => 'abc',
        ])->assertSessionHasErrors(['stats_view', 'value_mode', 'level_mode', 'target_level']);
    }

    public function test_settings_and_characteristics_are_owner_only(): void
    {
        $set = $this->makeSet();
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->patch(route('sets.stats-settings.update', $set), ['target_level' => 10])->assertForbidden();
        $this->actingAs($intruder)->put(route('sets.characteristics.update', $set), ['characteristics' => []])->assertForbidden();
        $this->assertNull($set->fresh()->target_level);
    }

    public function test_characteristics_replace_every_row(): void
    {
        $user = User::factory()->create();
        $set = $this->makeSet($user);

        $this->actingAs($user)->put(route('sets.characteristics.update', $set), [
            'characteristics' => [
                ['stat' => 'Force', 'source' => 'base', 'value' => 100],
                ['stat' => 'Vitalité', 'source' => 'manual', 'value' => 50],
            ],
        ])->assertRedirect();
        $this->assertSame(2, SetCharacteristic::count());

        $this->put(route('sets.characteristics.update', $set), [
            'characteristics' => [['stat' => 'Agilité', 'source' => 'scroll', 'value' => 100]],
        ]);
        $this->assertSame(['Agilité'], SetCharacteristic::pluck('stat')->all());

        $this->put(route('sets.characteristics.update', $set), ['characteristics' => []]);
        $this->assertSame(0, SetCharacteristic::count());
    }

    public function test_characteristics_validation(): void
    {
        $user = User::factory()->create();
        $set = $this->makeSet($user);

        $this->actingAs($user)->put(route('sets.characteristics.update', $set), [
            'characteristics' => [['stat' => 'Force', 'source' => 'potion', 'value' => 10000]],
        ])->assertSessionHasErrors(['characteristics.0.source', 'characteristics.0.value']);

        $this->put(route('sets.characteristics.update', $set), [])->assertSessionHasErrors('characteristics');

        // Only stats the calculator can add up are accepted.
        $this->put(route('sets.characteristics.update', $set), [
            'characteristics' => [['stat' => 'Lié au personnage', 'source' => 'manual', 'value' => 5]],
        ])->assertSessionHasErrors('characteristics');
        $this->assertSame(0, SetCharacteristic::count());
    }

    public function test_zero_values_are_dropped_and_duplicates_collapse(): void
    {
        $user = User::factory()->create();
        $set = $this->makeSet($user);

        $this->actingAs($user)->put(route('sets.characteristics.update', $set), [
            'characteristics' => [
                ['stat' => 'Force', 'source' => 'base', 'value' => 10],
                ['stat' => 'Force', 'source' => 'base', 'value' => 40],
                ['stat' => 'Chance', 'source' => 'base', 'value' => 0],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertSame([['Force', 40]], SetCharacteristic::all()->map(fn ($c) => [$c->stat, $c->value])->all());
    }
}
