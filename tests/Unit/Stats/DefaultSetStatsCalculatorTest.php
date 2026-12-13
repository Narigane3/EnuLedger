<?php

namespace Tests\Unit\Stats;

use App\Domain\Sets\ItemStatus;
use App\Domain\Stats\CharacteristicInput;
use App\Domain\Stats\CharacteristicSource;
use App\Domain\Stats\ConstraintStatus;
use App\Domain\Stats\DefaultSetStatsCalculator;
use App\Domain\Stats\GameSetInfo;
use App\Domain\Stats\LevelMode;
use App\Domain\Stats\SetStats;
use App\Domain\Stats\StatEffect;
use App\Domain\Stats\StatsInput;
use App\Domain\Stats\StatsItem;
use App\Domain\Stats\StatsSettings;
use App\Domain\Stats\StatsView;
use App\Domain\Stats\ValueMode;
use PHPUnit\Framework\TestCase;

class DefaultSetStatsCalculatorTest extends TestCase
{
    /**
     * @param  list<StatsItem>  $items
     * @param  list<CharacteristicInput>  $characteristics
     * @param  array<int, GameSetInfo>  $gameSets
     */
    private function calculate(array $items, ?StatsSettings $settings = null, array $characteristics = [], array $gameSets = [], int $unlinked = 0): SetStats
    {
        return (new DefaultSetStatsCalculator)->calculate(
            new StatsInput($items, $characteristics, $gameSets, $settings ?? new StatsSettings, $unlinked),
        );
    }

    /** @return array<string, array<string, int|string>> by stat */
    private function totals(SetStats $stats): array
    {
        $by = [];
        foreach ($stats->toArray()['totals'] as $row) {
            $by[$row['stat']] = $row;
        }

        return $by;
    }

    public function test_planned_view_counts_everything_but_sold_and_actual_only_equipped(): void
    {
        $items = [
            StatsBuilders::item(1, effects: [StatsBuilders::single('Force', 10)], status: ItemStatus::Equipped),
            StatsBuilders::item(2, effects: [StatsBuilders::single('Force', 20)], status: ItemStatus::ToBuy),
            StatsBuilders::item(3, effects: [StatsBuilders::single('Force', 40)], status: ItemStatus::ForSale),
            StatsBuilders::item(4, effects: [StatsBuilders::single('Force', 80)], status: ItemStatus::Sold),
            StatsBuilders::item(5, effects: [StatsBuilders::single('Force', 160)], status: ItemStatus::Bought),
        ];

        $planned = $this->calculate($items, new StatsSettings(view: StatsView::Planned));
        $actual = $this->calculate($items, new StatsSettings(view: StatsView::Actual));

        $this->assertSame(10 + 20 + 40 + 160, $this->totals($planned)['Force']['total']);
        $this->assertSame(10, $this->totals($actual)['Force']['total']);
        $this->assertSame('planned', $planned->toArray()['view']);
        $this->assertSame('actual', $actual->toArray()['view']);
    }

    public function test_value_modes_on_a_range_and_single_values(): void
    {
        $items = [
            StatsBuilders::item(1, effects: [StatsBuilders::range('Force', 7, 10), StatsBuilders::single('Vitalité', 100)]),
        ];

        $min = $this->totals($this->calculate($items, new StatsSettings(valueMode: ValueMode::Min)));
        $avg = $this->totals($this->calculate($items, new StatsSettings(valueMode: ValueMode::Avg)));
        $max = $this->totals($this->calculate($items, new StatsSettings(valueMode: ValueMode::Max)));

        $this->assertSame(7, $min['Force']['items']);
        $this->assertSame(9, $avg['Force']['items'], '(7 + 10) / 2 = 8.5 rounded half up');
        $this->assertSame(10, $max['Force']['items']);
        foreach ([$min, $avg, $max] as $totals) {
            $this->assertSame(100, $totals['Vitalité']['items'], 'single values are identical in every mode');
        }
    }

    public function test_negative_single_values_are_kept(): void
    {
        $totals = $this->totals($this->calculate([StatsBuilders::item(1, effects: [StatsBuilders::single('Tacle', -12)])]));

        $this->assertSame(-12, $totals['Tacle']['total']);
    }

    public function test_the_same_catalogue_item_counts_once(): void
    {
        $items = [
            StatsBuilders::item(1, effects: [StatsBuilders::single('Force', 10)], catalogId: 500),
            StatsBuilders::item(2, effects: [StatsBuilders::single('Force', 10)], catalogId: 500),
        ];

        $this->assertSame(10, $this->totals($this->calculate($items))['Force']['total']);
    }

    public function test_active_and_text_effects_are_not_aggregated(): void
    {
        $items = [StatsBuilders::item(1, effects: [
            new StatEffect('PA', -1, 0, -1, isActive: true),
            new StatEffect('dommages Neutre', 8, 10, 10, isActive: true),
            new StatEffect('-special spell-', 1, 0, 1),
            new StatEffect('Échangeable :', 0, 0, 0),
            StatsBuilders::single('Initiative', 50),
        ])];

        $totals = $this->totals($this->calculate($items));

        $this->assertSame(['Initiative'], array_keys($totals));
    }

    public function test_characteristics_columns_and_ordering(): void
    {
        $items = [StatsBuilders::item(1, effects: [StatsBuilders::single('Force', 30), StatsBuilders::single('PA', 1), StatsBuilders::single('% Résistance Feu', 5)])];
        $characteristics = [
            new CharacteristicInput('Force', CharacteristicSource::Base, 100),
            new CharacteristicInput('Force', CharacteristicSource::Scroll, 100),
            new CharacteristicInput('Force', CharacteristicSource::Manual, 1),
            new CharacteristicInput('Agilité', CharacteristicSource::Base, 50),
            new CharacteristicInput('Inconnu', CharacteristicSource::Base, 999),
        ];

        $stats = $this->calculate($items, characteristics: $characteristics);
        $totals = $this->totals($stats);

        $this->assertSame(
            ['stat' => 'Force', 'group' => 'characteristics', 'base' => 100, 'scroll' => 100, 'manual' => 1, 'items' => 30, 'panoplies' => 0, 'total' => 231],
            $totals['Force'],
        );
        $this->assertArrayNotHasKey('Inconnu', $totals, 'stats outside the catalogue are ignored');
        // characteristics, then combat, then resistance; alphabetical inside a group
        $this->assertSame(['Agilité', 'Force', 'PA', '% Résistance Feu'], array_column($stats->toArray()['totals'], 'stat'));
    }

    public function test_all_zero_rows_are_omitted_but_cancelling_columns_are_kept(): void
    {
        $stats = $this->calculate(
            [StatsBuilders::item(1, effects: [StatsBuilders::single('Force', 10)])],
            characteristics: [new CharacteristicInput('Force', CharacteristicSource::Manual, -10), new CharacteristicInput('Chance', CharacteristicSource::Base, 0)],
        );
        $totals = $this->totals($stats);

        $this->assertSame(0, $totals['Force']['total']);
        $this->assertArrayNotHasKey('Chance', $totals);
    }

    public function test_panoplie_tiers_are_cumulative(): void
    {
        $set = StatsBuilders::panoplie();
        $items = [
            StatsBuilders::item(1, gameSetId: 1, effects: [StatsBuilders::single('Force', 1)], catalogId: 1001),
            StatsBuilders::item(2, gameSetId: 1, catalogId: 1002),
            StatsBuilders::item(3, gameSetId: 1, catalogId: 1003),
        ];

        $stats = $this->calculate($items, gameSets: [1 => $set]);
        $panoplie = $stats->toArray()['panoplies'][0];
        $totals = $this->totals($stats);

        $this->assertSame(3, $panoplie['owned']);
        $this->assertSame(5, $panoplie['total']);
        $this->assertSame(3, $panoplie['activeTier']);
        $this->assertSame([['stat' => 'Force', 'value' => 10], ['stat' => 'Vitalité', 'value' => 5]], $panoplie['activeEffects']);
        $this->assertSame(5, $panoplie['nextTier'], 'tier 4 does not exist: the next tier is 5');
        $this->assertSame([['stat' => 'Force', 'delta' => 10], ['stat' => 'Vitalité', 'delta' => 10]], $panoplie['nextGain']);
        $this->assertSame(10, $totals['Force']['panoplies'], 'the tier replaces the lower tiers, it is not added to them');
        $this->assertSame(11, $totals['Force']['total']);
        $this->assertSame(5, $totals['Vitalité']['panoplies']);
        $this->assertSame([['itemId' => 1, 'name' => 'Item'], ['itemId' => 2, 'name' => 'Item'], ['itemId' => 3, 'name' => 'Item']], $panoplie['ownedItems']);
    }

    public function test_next_tier_when_the_following_tier_is_adjacent(): void
    {
        $set = StatsBuilders::panoplie();
        $items = [
            StatsBuilders::item(1, gameSetId: 1, catalogId: 1001),
            StatsBuilders::item(2, gameSetId: 1, catalogId: 1002),
        ];

        $panoplie = $this->calculate($items, gameSets: [1 => $set])->toArray()['panoplies'][0];

        $this->assertSame(2, $panoplie['activeTier']);
        $this->assertSame(3, $panoplie['nextTier']);
        $this->assertSame([['stat' => 'Force', 'delta' => 5], ['stat' => 'Vitalité', 'delta' => 5]], $panoplie['nextGain']);
    }

    public function test_below_the_first_tier_there_is_no_active_bonus(): void
    {
        $stats = $this->calculate([StatsBuilders::item(1, gameSetId: 1, catalogId: 1001)], gameSets: [1 => StatsBuilders::panoplie()]);
        $panoplie = $stats->toArray()['panoplies'][0];

        $this->assertSame(1, $panoplie['owned']);
        $this->assertNull($panoplie['activeTier']);
        $this->assertSame([], $panoplie['activeEffects']);
        $this->assertSame(2, $panoplie['nextTier']);
        $this->assertSame([['stat' => 'Force', 'delta' => 5]], $panoplie['nextGain']);
        $this->assertSame([], $stats->toArray()['totals']);
    }

    public function test_complete_panoplie_has_no_next_tier_and_lists_missing_pieces(): void
    {
        $set = StatsBuilders::panoplie();
        $complete = array_map(fn (int $i) => StatsBuilders::item($i, gameSetId: 1, catalogId: 1000 + $i), [1, 2, 3, 4, 5]);

        $panoplie = $this->calculate($complete, gameSets: [1 => $set])->toArray()['panoplies'][0];
        $this->assertSame(5, $panoplie['activeTier']);
        $this->assertNull($panoplie['nextTier']);
        $this->assertSame([], $panoplie['nextGain']);
        $this->assertSame([], $panoplie['missingPieces']);

        $partial = $this->calculate(array_slice($complete, 0, 2), gameSets: [1 => $set])->toArray()['panoplies'][0];
        $this->assertSame(
            [['catalogItemId' => 1003, 'name' => 'Pièce 2', 'level' => 30], ['catalogItemId' => 1004, 'name' => 'Pièce 3', 'level' => 40], ['catalogItemId' => 1005, 'name' => 'Pièce 4', 'level' => 50]],
            $partial['missingPieces'],
        );
    }

    public function test_panoplie_pieces_follow_the_view(): void
    {
        $items = [
            StatsBuilders::item(1, gameSetId: 1, catalogId: 1001, status: ItemStatus::Equipped),
            StatsBuilders::item(2, gameSetId: 1, catalogId: 1002, status: ItemStatus::ToBuy),
        ];

        $planned = $this->calculate($items, new StatsSettings(view: StatsView::Planned), gameSets: [1 => StatsBuilders::panoplie()]);
        $actual = $this->calculate($items, new StatsSettings(view: StatsView::Actual), gameSets: [1 => StatsBuilders::panoplie()]);

        $this->assertSame(2, $planned->toArray()['panoplies'][0]['owned']);
        $this->assertSame(1, $actual->toArray()['panoplies'][0]['owned']);
    }

    public function test_required_level_is_the_highest_counted_item(): void
    {
        $items = [
            StatsBuilders::item(1, 'Petit', level: 50),
            StatsBuilders::item(2, 'Grand', level: 180),
            StatsBuilders::item(3, 'Vendu', level: 200, status: ItemStatus::Sold),
        ];

        $level = $this->calculate($items)->toArray()['level'];

        $this->assertSame(180, $level['required']);
        $this->assertSame(['itemId' => 2, 'name' => 'Grand', 'level' => 180], $level['requiredBy']);
        $this->assertSame(180, $level['reference']);
        $this->assertSame('computed', $level['mode']);
        $this->assertFalse($level['targetWarning']);
    }

    public function test_no_item_means_level_zero_and_no_constraint(): void
    {
        $stats = $this->calculate([]);

        $this->assertSame(0, $stats->toArray()['level']['required']);
        $this->assertNull($stats->toArray()['level']['requiredBy']);
        $this->assertSame([], $stats->constraints);
        $this->assertSame(0, $stats->failing());
    }

    public function test_target_level_warning(): void
    {
        $items = [StatsBuilders::item(1, level: 150)];

        $this->assertTrue($this->calculate($items, new StatsSettings(targetLevel: 140))->toArray()['level']['targetWarning']);
        $this->assertFalse($this->calculate($items, new StatsSettings(targetLevel: 150))->toArray()['level']['targetWarning']);
        $this->assertSame(140, $this->calculate($items, new StatsSettings(targetLevel: 140))->toArray()['level']['target']);
    }

    public function test_manual_level_becomes_the_reference_and_flags_too_high_items(): void
    {
        $items = [
            StatsBuilders::item(1, 'Chapeau', level: 120),
            StatsBuilders::item(2, 'Cape', level: 90),
        ];

        $stats = $this->calculate($items, new StatsSettings(levelMode: LevelMode::Manual, manualLevel: 100));
        $level = $stats->toArray()['level'];

        $this->assertSame(120, $level['required']);
        $this->assertSame(100, $level['reference']);
        $this->assertSame('manual', $level['mode']);

        $this->assertCount(1, $stats->constraints, 'only the item above the reference level has a constraint');
        $result = $stats->constraints[0]->results[0];
        $this->assertSame(1, $stats->constraints[0]->setItemId);
        $this->assertSame(ConstraintStatus::Fail, $result->status);
        $this->assertSame('Niveau 120', $result->label);
        $this->assertSame(120, $result->required);
        $this->assertSame(100, $result->actual);
        $this->assertSame(20, $result->missing);
        $this->assertSame(1, $stats->failing());
    }

    public function test_manual_mode_without_a_level_falls_back_to_the_required_level(): void
    {
        $level = $this->calculate([StatsBuilders::item(1, level: 77)], new StatsSettings(levelMode: LevelMode::Manual))->toArray()['level'];

        $this->assertSame(77, $level['reference']);
    }

    public function test_an_item_cannot_satisfy_its_own_condition(): void
    {
        // +40 Force item that requires Force > 99, the user has 70 base Force and another item gives 10: with its own 40 it would reach 120.
        $item = StatsBuilders::item(1, 'Arme', effects: [StatsBuilders::single('Force', 40)], conditions: StatsBuilders::leaf('Force', '>', 99));
        $other = StatsBuilders::item(2, 'Anneau', effects: [StatsBuilders::single('Force', 10)]);

        $stats = $this->calculate([$item, $other], characteristics: [new CharacteristicInput('Force', CharacteristicSource::Base, 70)]);

        $result = $stats->constraints[0]->results[0];
        $this->assertSame(120, $this->totals($stats)['Force']['total'], 'totals do include everything');
        $this->assertSame(ConstraintStatus::Fail, $result->status);
        $this->assertSame(80, $result->actual, 'only the 70 typed points and the other item (10) count');
        $this->assertSame(20, $result->missing);
    }

    public function test_the_panoplie_bonus_an_item_triggers_does_not_count_for_that_item(): void
    {
        // Two pieces give +5 Force. The item requires Force > 4: without its own contribution (1 piece left) no bonus applies.
        $set = StatsBuilders::panoplie();
        $items = [
            StatsBuilders::item(1, gameSetId: 1, catalogId: 1001, conditions: StatsBuilders::leaf('Force', '>', 4)),
            StatsBuilders::item(2, gameSetId: 1, catalogId: 1002),
        ];

        $stats = $this->calculate($items, gameSets: [1 => $set]);

        $this->assertSame(5, $this->totals($stats)['Force']['panoplies']);
        $result = $stats->constraints[0]->results[0];
        $this->assertSame(ConstraintStatus::Fail, $result->status);
        $this->assertSame(0, $result->actual);
    }

    public function test_pa_and_pm_defaults_are_used_for_conditions_only(): void
    {
        $item = StatsBuilders::item(1, conditions: [
            'is_operand' => false, 'relation' => 'and',
            'children' => [StatsBuilders::leaf('PA', '<', 7), StatsBuilders::leaf('PM', '<', 4)],
        ]);

        $stats = $this->calculate([$item]);

        $this->assertSame(0, $stats->failing(), 'default 6 PA / 3 PM satisfy PA < 7 and PM < 4');
        $this->assertSame(DefaultSetStatsCalculator::DEFAULT_BASE_PA, $stats->constraints[0]->results[0]->actual);
        $this->assertSame(DefaultSetStatsCalculator::DEFAULT_BASE_PM, $stats->constraints[0]->results[1]->actual);
        $this->assertSame([], $stats->toArray()['totals'], 'the defaults are not shown in the totals');
    }

    public function test_typed_pa_base_replaces_the_default(): void
    {
        $item = StatsBuilders::item(1, conditions: StatsBuilders::leaf('PA', '<', 7));

        $stats = $this->calculate([$item], characteristics: [new CharacteristicInput('PA', CharacteristicSource::Base, 7)]);

        $this->assertSame(ConstraintStatus::Fail, $stats->constraints[0]->results[0]->status);
        $this->assertSame(7, $stats->constraints[0]->results[0]->actual);
    }

    public function test_other_items_pa_bonus_counts_for_conditions(): void
    {
        $item = StatsBuilders::item(1, conditions: StatsBuilders::leaf('PA', '<', 8));
        $booster = StatsBuilders::item(2, effects: [StatsBuilders::single('PA', 2)]);

        $stats = $this->calculate([$item, $booster]);

        $this->assertSame(8, $stats->constraints[0]->results[0]->actual, '6 default + 2 from the other item');
        $this->assertSame(ConstraintStatus::Fail, $stats->constraints[0]->results[0]->status);
    }

    public function test_unknown_conditions_are_listed_without_failing(): void
    {
        $item = StatsBuilders::item(1, 'Cape', conditions: StatsBuilders::leaf('Être abonné', '=', 1));

        $stats = $this->calculate([$item]);

        $this->assertSame(0, $stats->failing());
        $this->assertSame(ConstraintStatus::Unknown, $stats->constraints[0]->results[0]->status);
        $this->assertSame('Être abonné = 1', $stats->constraints[0]->results[0]->raw);
        $this->assertSame('Cape', $stats->constraints[0]->name);
    }

    public function test_items_without_condition_have_no_constraint_entry(): void
    {
        $stats = $this->calculate([StatsBuilders::item(1, level: 10), StatsBuilders::item(2, level: 20)]);

        $this->assertSame([], $stats->constraints);
        $this->assertSame([], $stats->toArray()['constraints']);
    }

    public function test_uncounted_items_have_no_constraints(): void
    {
        $sold = StatsBuilders::item(1, status: ItemStatus::Sold, conditions: StatsBuilders::leaf('Force', '>', 999));

        $this->assertSame([], $this->calculate([$sold])->constraints);
    }

    public function test_unlinked_count_is_passed_through(): void
    {
        $this->assertSame(3, $this->calculate([], unlinked: 3)->unlinkedCount);
        $this->assertSame(3, $this->calculate([], unlinked: 3)->toArray()['unlinkedCount']);
    }

    public function test_totals_by_stat_for_snapshots_and_comparison(): void
    {
        $stats = $this->calculate([StatsBuilders::item(1, effects: [StatsBuilders::single('Force', 10), StatsBuilders::single('PA', 1)])]);

        $this->assertSame(['Force' => 10, 'PA' => 1], $stats->totalsByStat());
    }

    public function test_to_array_shape(): void
    {
        $array = $this->calculate([StatsBuilders::item(1, conditions: StatsBuilders::leaf('Force', '>', 99))])->toArray();

        $this->assertSame(
            ['view', 'valueMode', 'unlinkedCount', 'totals', 'level', 'panoplies', 'constraints', 'failing'],
            array_keys($array),
        );
        $this->assertSame(['itemId', 'name', 'results'], array_keys($array['constraints'][0]));
        $this->assertSame(['kind', 'status', 'label', 'required', 'actual', 'missing', 'stat', 'raw'], array_keys($array['constraints'][0]['results'][0]));
        $this->assertSame(1, $array['failing']);
    }
}
