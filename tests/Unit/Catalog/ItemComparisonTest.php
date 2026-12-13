<?php

namespace Tests\Unit\Catalog;

use App\Domain\Catalog\ItemComparison;
use PHPUnit\Framework\TestCase;

class ItemComparisonTest extends TestCase
{
    private function effect(string $stat, int $value): array
    {
        return ['stat' => $stat, 'formatted' => "$value $stat", 'value' => $value];
    }

    public function test_rows_are_the_union_of_stats_with_one_value_per_item(): void
    {
        $rows = ItemComparison::rows([
            [$this->effect('Force', 20), $this->effect('Vitalité', 10)],
            [$this->effect('Force', 15)],
        ]);

        $force = collect($rows)->firstWhere('stat', 'Force');
        $vitality = collect($rows)->firstWhere('stat', 'Vitalité');

        $this->assertSame([['formatted' => '20 Force', 'value' => 20], ['formatted' => '15 Force', 'value' => 15]], $force['values']);
        $this->assertSame([['formatted' => '10 Vitalité', 'value' => 10], null], $vitality['values']);
    }

    public function test_the_best_value_is_the_highest_and_ties_are_all_best(): void
    {
        $rows = ItemComparison::rows([
            [$this->effect('Force', 20), $this->effect('Agilité', 30)],
            [$this->effect('Force', 15), $this->effect('Agilité', 30)],
            [$this->effect('Force', 20), $this->effect('Agilité', 10)],
        ]);

        $this->assertSame([0, 2], collect($rows)->firstWhere('stat', 'Force')['bestIndexes']);
        $this->assertSame([0, 1], collect($rows)->firstWhere('stat', 'Agilité')['bestIndexes']);
    }

    public function test_there_is_no_best_when_one_item_has_the_stat_or_all_values_are_equal(): void
    {
        $rows = ItemComparison::rows([
            [$this->effect('Force', 20), $this->effect('Sagesse', 5)],
            [$this->effect('Force', 20)],
        ]);

        $this->assertSame([], collect($rows)->firstWhere('stat', 'Force')['bestIndexes']);
        $this->assertSame([], collect($rows)->firstWhere('stat', 'Sagesse')['bestIndexes']);
    }

    public function test_rows_are_sorted_by_how_many_items_have_the_stat_then_by_name(): void
    {
        $rows = ItemComparison::rows([
            [$this->effect('Vitalité', 1), $this->effect('Zèle', 1), $this->effect('Agilité', 1)],
            [$this->effect('Vitalité', 2), $this->effect('Zèle', 2)],
            [$this->effect('Vitalité', 3)],
        ]);

        $this->assertSame(['Vitalité', 'Zèle', 'Agilité'], array_column($rows, 'stat'));
    }

    public function test_the_strongest_line_is_kept_when_a_stat_appears_twice_on_an_item(): void
    {
        $rows = ItemComparison::rows([
            [$this->effect('Force', 5), $this->effect('Force', 12)],
            [$this->effect('Force', 10)],
        ]);

        $this->assertSame(12, $rows[0]['values'][0]['value']);
        $this->assertSame([0], $rows[0]['bestIndexes']);
    }

    public function test_weapon_rows_only_exist_when_an_item_is_a_weapon(): void
    {
        $this->assertSame([], ItemComparison::weaponRows([null, null]));

        $rows = ItemComparison::weaponRows([
            ['ap_cost' => 3, 'range' => ['min' => 1, 'max' => 1], 'critical_hit_probability' => 30, 'critical_hit_bonus' => 5, 'max_cast_per_turn' => 1],
            null,
        ]);

        $byLabel = array_column($rows, 'values', 'label');
        $this->assertSame(['3', null], $byLabel['Coût en PA']);
        $this->assertSame(['1-1', null], $byLabel['Portée']);
        $this->assertSame(['30 % (+5)', null], $byLabel['Coup critique']);
        $this->assertSame(['1', null], $byLabel['Lancers par tour']);
    }
}
