<?php

namespace App\Domain\Catalog;

/**
 * Pure comparison of 2 to 4 catalogue items, stat by stat.
 *
 * The "best" value of a stat is the highest one: the rule is deliberately simple and shown as a
 * hint only (a negative resistance or a cost can be better when lower: the UI never decides for you).
 */
final class ItemComparison
{
    public const MIN_ITEMS = 2;

    public const MAX_ITEMS = 4;

    /**
     * @param  array<int, array<int, array{stat: string, formatted: string, value: int}>>  $effectsPerItem  one list of effects per compared item
     * @return list<array{stat: string, values: list<array{formatted: string, value: int}|null>, bestIndexes: list<int>}>
     */
    public static function rows(array $effectsPerItem): array
    {
        /** @var array<string, array<int, array{formatted: string, value: int}>> $byStat */
        $byStat = [];
        foreach ($effectsPerItem as $index => $effects) {
            foreach ($effects as $effect) {
                $current = $byStat[$effect['stat']][$index] ?? null;

                // The same stat can appear twice on an item: keep the strongest line.
                if ($current === null || $effect['value'] > $current['value']) {
                    $byStat[$effect['stat']][$index] = ['formatted' => $effect['formatted'], 'value' => $effect['value']];
                }
            }
        }

        $count = count($effectsPerItem);
        $rows = [];
        foreach ($byStat as $stat => $perItem) {
            $values = [];
            for ($i = 0; $i < $count; $i++) {
                $values[] = $perItem[$i] ?? null;
            }

            $rows[] = ['stat' => $stat, 'values' => $values, 'bestIndexes' => self::bestIndexes($values)];
        }

        usort($rows, function (array $a, array $b): int {
            $present = fn (array $row) => count(array_filter($row['values']));

            return [$present($b), CatalogPayloadMapper::searchName($a['stat'])] <=> [$present($a), CatalogPayloadMapper::searchName($b['stat'])];
        });

        return $rows;
    }

    /**
     * Weapon lines, only when at least one item has weapon data.
     *
     * @param  array<int, array<string, mixed>|null>  $weapons  the `weapon` json of each item (null when not a weapon)
     * @return array<int, array{label: string, values: array<int, string|null>}>
     */
    public static function weaponRows(array $weapons): array
    {
        if (array_filter($weapons) === []) {
            return [];
        }

        $line = fn (string $label, callable $format) => [
            'label' => $label,
            'values' => array_map(fn (?array $weapon) => $weapon === null ? null : $format($weapon), $weapons),
        ];

        $rows = [
            $line('Coût en PA', fn (array $w) => isset($w['ap_cost']) ? (string) $w['ap_cost'] : null),
            $line('Portée', fn (array $w) => isset($w['range']['min'], $w['range']['max']) ? "{$w['range']['min']}-{$w['range']['max']}" : null),
            $line('Coup critique', fn (array $w) => isset($w['critical_hit_probability'])
                ? "{$w['critical_hit_probability']} %".(isset($w['critical_hit_bonus']) ? " (+{$w['critical_hit_bonus']})" : '')
                : null),
            $line('Lancers par tour', fn (array $w) => isset($w['max_cast_per_turn']) ? (string) $w['max_cast_per_turn'] : null),
        ];

        return array_values(array_filter($rows, fn (array $row) => array_filter($row['values'], fn ($v) => $v !== null) !== []));
    }

    /**
     * @param  list<array{formatted: string, value: int}|null>  $values
     * @return list<int>
     */
    private static function bestIndexes(array $values): array
    {
        $present = array_filter($values);

        if (count($present) < 2) {
            return [];
        }

        $numbers = array_map(fn (array $v) => $v['value'], $present);

        if (count(array_unique($numbers)) === 1) {
            return [];
        }

        $max = max($numbers);

        return array_keys(array_filter($numbers, fn (int $n) => $n === $max));
    }
}
