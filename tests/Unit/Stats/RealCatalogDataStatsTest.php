<?php

namespace Tests\Unit\Stats;

use App\Domain\Sets\ItemStatus;
use App\Domain\Stats\ConstraintStatus;
use App\Domain\Stats\DefaultSetStatsCalculator;
use App\Domain\Stats\GameSetInfo;
use App\Domain\Stats\StatEffect;
use App\Domain\Stats\StatsInput;
use App\Domain\Stats\StatsItem;
use App\Domain\Stats\StatsSettings;
use PHPUnit\Framework\TestCase;

/**
 * End-to-end check of the calculator on real API payloads (tests/Fixtures/catalog): Bouftou set pieces,
 * ranged effects, real condition trees.
 */
class RealCatalogDataStatsTest extends TestCase
{
    /**
     * Same effective-value rule as the sync (CatalogPayloadMapper): the API flags single values with ignore_int_max.
     *
     * @param  array<string, mixed>  $effect
     */
    private static function effect(array $effect): StatEffect
    {
        $min = (int) $effect['int_minimum'];
        $max = (int) $effect['int_maximum'];
        $value = ($effect['ignore_int_max'] ?? false) ? $min : $max;

        return new StatEffect((string) $effect['type']['name'], $min, $max, $value, (bool) ($effect['type']['is_active'] ?? false));
    }

    /** @return array{items: list<array<string, mixed>>, set: array<string, mixed>} */
    private function bouftou(): array
    {
        $equipment = json_decode((string) file_get_contents(__DIR__.'/../../Fixtures/catalog/equipment.json'), true, 512, JSON_THROW_ON_ERROR)['items'];
        $sets = json_decode((string) file_get_contents(__DIR__.'/../../Fixtures/catalog/sets.json'), true, 512, JSON_THROW_ON_ERROR)['sets'];

        $pieces = array_values(array_filter($equipment, fn (array $i) => ($i['parent_set']['id'] ?? null) === 1));
        $set = current(array_filter($sets, fn (array $s) => $s['ankama_id'] === 1));
        $this->assertNotFalse($set);
        $this->assertGreaterThanOrEqual(3, count($pieces));

        return ['items' => $pieces, 'set' => $set];
    }

    public function test_bouftou_panoplie_from_the_real_fixtures(): void
    {
        ['items' => $pieces, 'set' => $set] = $this->bouftou();

        $bonuses = [];
        foreach ($set['effects'] as $count => $effects) {
            $bonuses[(int) $count] = array_map(fn (array $e) => self::effect($e), $effects ?? []);
        }
        $gameSet = new GameSetInfo(
            1,
            $set['name'],
            $set['items'],
            $bonuses,
            array_map(fn (array $p) => ['catalogItemId' => $p['ankama_id'], 'name' => $p['name'], 'level' => $p['level']], $pieces),
        );

        $items = [];
        foreach (array_slice($pieces, 0, 3) as $index => $piece) {
            $items[] = new StatsItem(
                $index + 1,
                $piece['ankama_id'],
                $piece['name'],
                $piece['level'],
                1,
                ItemStatus::Equipped,
                array_map(fn (array $e) => self::effect($e), $piece['effects'] ?? []),
                $piece['conditions'] ?? null,
            );
        }

        $stats = (new DefaultSetStatsCalculator)->calculate(new StatsInput($items, [], [1 => $gameSet], new StatsSettings));
        $array = $stats->toArray();
        $panoplie = $array['panoplies'][0];

        // 3 pieces: the fixture defines a tier 3 (10 Force, 10 Intelligence, 10 Vitalité...).
        $this->assertSame(3, $panoplie['owned']);
        $this->assertSame($set['items'], $panoplie['total']);
        $this->assertSame(3, $panoplie['activeTier']);
        $force = array_values(array_filter($panoplie['activeEffects'], fn (array $e) => $e['stat'] === 'Force'));
        $this->assertSame(10, $force[0]['value']);
        $this->assertCount(count($pieces) - 3, $panoplie['missingPieces']);
        $this->assertSame(max(array_map(fn (array $p) => $p['level'], array_slice($pieces, 0, 3))), $array['level']['required']);

        // Totals only contain whitelisted stats, each with its group.
        foreach ($array['totals'] as $row) {
            $this->assertContains($row['group'], ['characteristics', 'combat', 'damage', 'resistance']);
        }
        $totals = array_column($array['totals'], null, 'stat');
        $this->assertSame(10, $totals['Force']['panoplies']);
    }

    public function test_real_condition_trees_are_evaluated(): void
    {
        $equipment = json_decode((string) file_get_contents(__DIR__.'/../../Fixtures/catalog/equipment.json'), true, 512, JSON_THROW_ON_ERROR)['items'];
        $badoul = current(array_filter($equipment, fn (array $i) => $i['name'] === 'La crinière de Badoul'));
        $this->assertNotFalse($badoul);
        // Real shape: PM < 5.
        $this->assertSame('<', $badoul['conditions']['condition']['operator']);

        $item = new StatsItem(
            1,
            $badoul['ankama_id'],
            $badoul['name'],
            $badoul['level'],
            null,
            ItemStatus::Equipped,
            array_map(fn (array $e) => self::effect($e), $badoul['effects']),
            $badoul['conditions'],
        );

        $stats = (new DefaultSetStatsCalculator)->calculate(new StatsInput([$item], [], [], new StatsSettings));

        // Default 3 PM, the crown itself gives +1 PM that must not count against its own condition.
        $result = $stats->constraints[0]->results[0];
        $this->assertSame(ConstraintStatus::Ok, $result->status);
        $this->assertSame('PM < 5', $result->label);
        $this->assertSame(3, $result->actual);
        // Active weapon damage lines (type.is_active) are ignored, the PM bonus is aggregated.
        $totals = array_column($stats->toArray()['totals'], null, 'stat');
        $this->assertSame(1, $totals['PM']['items']);
        $this->assertArrayNotHasKey('dommages Neutre', $totals);
    }

    public function test_every_real_equipment_condition_tree_can_be_evaluated_without_error(): void
    {
        $equipment = json_decode((string) file_get_contents(__DIR__.'/../../Fixtures/catalog/equipment.json'), true, 512, JSON_THROW_ON_ERROR)['items'];

        $withConditions = array_filter($equipment, fn (array $i) => ! empty($i['conditions']));
        $this->assertNotEmpty($withConditions);

        foreach ($withConditions as $piece) {
            $item = new StatsItem(1, $piece['ankama_id'], $piece['name'], $piece['level'], null, ItemStatus::Equipped, [], $piece['conditions']);
            $stats = (new DefaultSetStatsCalculator)->calculate(new StatsInput([$item], [], [], new StatsSettings));

            $this->assertNotEmpty($stats->constraints, $piece['name']);
        }
    }
}
