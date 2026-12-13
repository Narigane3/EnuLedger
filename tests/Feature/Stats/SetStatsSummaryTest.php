<?php

namespace Tests\Feature\Stats;

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

class SetStatsSummaryTest extends StatsTestCase
{
    public function test_the_set_page_exposes_the_level_and_failing_constraints(): void
    {
        $user = User::factory()->create();
        $set = $this->makeSet($user);

        $strength = $this->linkItem($set, 'hat', 'Coiffe exigeante', 80, [['Vitalité', 10]], conditions: [
            'condition' => ['operator' => '>', 'int_value' => 99, 'element' => ['name' => 'Force', 'id' => 10]],
            'is_operand' => true,
        ]);
        $plain = $this->linkItem($set, 'cloak', 'Cape simple', 150, [['Vitalité', 10]]);

        // Reference level typed lower than the cape: a level constraint fails, the strength one too.
        $this->actingAs($user)->patch(route('sets.stats-settings.update', $set), ['level_mode' => 'manual', 'manual_level' => 100]);

        $this->get(route('sets.show', $set))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('sets/show')
                ->where('statsSummary.requiredLevel', 150)
                ->where('statsSummary.referenceLevel', 100)
                ->where('statsSummary.failing', 2)
                ->has('statsSummary.constraints', 2)
                ->where('statsSummary.constraints', function ($constraints) use ($strength, $plain) {
                    $by = collect($constraints)->keyBy('itemId');

                    $force = collect($by[$strength->id]['results'])->firstWhere('kind', 'characteristic');
                    $level = collect($by[$plain->id]['results'])->firstWhere('kind', 'level');

                    return $force['status'] === 'fail' && $force['missing'] > 0 && $force['stat'] === 'Force'
                        && $level['status'] === 'fail' && $level['required'] === 150 && $level['actual'] === 100;
                }));
    }

    public function test_a_satisfied_stat_condition_is_not_reported(): void
    {
        $user = User::factory()->create();
        $set = $this->makeSet($user);
        $this->linkItem($set, 'hat', 'Coiffe exigeante', 80, [], conditions: [
            'condition' => ['operator' => '>', 'int_value' => 99, 'element' => ['name' => 'Force', 'id' => 10]],
            'is_operand' => true,
        ]);
        $set->characteristics()->create(['stat' => 'Force', 'source' => 'base', 'value' => 150]);

        $this->actingAs($user)->get(route('sets.show', $set))
            ->assertInertia(fn (Assert $page) => $page
                ->where('statsSummary.failing', 0)
                ->where('statsSummary.constraints', []));
    }

    public function test_an_item_does_not_satisfy_its_own_condition(): void
    {
        $user = User::factory()->create();
        $set = $this->makeSet($user);
        $this->linkItem($set, 'hat', 'Coiffe qui se valide', 80, [['Force', 120]], conditions: [
            'condition' => ['operator' => '>', 'int_value' => 99, 'element' => ['name' => 'Force', 'id' => 10]],
            'is_operand' => true,
        ]);

        $this->actingAs($user)->get(route('sets.show', $set))
            ->assertInertia(fn (Assert $page) => $page->where('statsSummary.failing', 1));
    }

    public function test_a_set_without_catalogue_links_has_an_empty_summary(): void
    {
        $user = User::factory()->create();
        $set = $this->makeSet($user);

        $this->actingAs($user)->get(route('sets.show', $set))
            ->assertInertia(fn (Assert $page) => $page
                ->where('statsSummary.requiredLevel', 0)
                ->where('statsSummary.failing', 0)
                ->where('statsSummary.constraints', []));
    }
}
