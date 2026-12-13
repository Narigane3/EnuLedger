<?php

namespace Tests\Unit\Stats;

use App\Domain\Sets\ItemStatus;
use App\Domain\Stats\GameSetInfo;
use App\Domain\Stats\StatEffect;
use App\Domain\Stats\StatsItem;

/** Small builders shared by the statistics unit tests. */
final class StatsBuilders
{
    /** A ranged effect: "7 à 10 Force". */
    public static function range(string $stat, int $min, int $max): StatEffect
    {
        return new StatEffect($stat, $min, $max, $max);
    }

    /** A single value effect: "+5 Force". */
    public static function single(string $stat, int $value): StatEffect
    {
        return new StatEffect($stat, $value, 0, $value);
    }

    /**
     * @param  list<StatEffect>  $effects
     * @param  array<string, mixed>|null  $conditions
     */
    public static function item(
        int $id,
        string $name = 'Item',
        int $level = 1,
        ItemStatus $status = ItemStatus::Equipped,
        array $effects = [],
        ?int $gameSetId = null,
        ?array $conditions = null,
        ?int $catalogId = null,
    ): StatsItem {
        return new StatsItem($id, $catalogId ?? $id + 1000, $name, $level, $gameSetId, $status, $effects, $conditions);
    }

    /**
     * A 5-piece panoplie whose cumulative tiers are: 2 pieces = 5 Force, 3 = 10 Force + 5 Vitalité, 5 = 20 Force + 15 Vitalité.
     *
     * @param  list<int>  $catalogIds
     */
    public static function panoplie(int $id = 1, array $catalogIds = [1001, 1002, 1003, 1004, 1005]): GameSetInfo
    {
        return new GameSetInfo(
            $id,
            'Panoplie test',
            5,
            [
                1 => [],
                2 => [self::single('Force', 5)],
                3 => [self::single('Force', 10), self::single('Vitalité', 5)],
                5 => [self::single('Force', 20), self::single('Vitalité', 15)],
            ],
            array_map(fn (int $cid, int $i) => ['catalogItemId' => $cid, 'name' => "Pièce $i", 'level' => 10 * ($i + 1)], $catalogIds, array_keys($catalogIds)),
        );
    }

    /** @return array<string, mixed> */
    public static function leaf(string $element, string $operator, int $value): array
    {
        return ['condition' => ['operator' => $operator, 'int_value' => $value, 'element' => ['name' => $element, 'id' => 1]], 'is_operand' => true];
    }
}
