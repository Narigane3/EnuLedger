<?php

namespace App\Domain\Stats;

/** Everything SetStatsCalculator needs; built by the persistence adapter, no database access in the calculator. */
final readonly class StatsInput
{
    /**
     * @param  list<StatsItem>  $items  every linked line of the set (all statuses; the calculator applies the view)
     * @param  list<CharacteristicInput>  $characteristics
     * @param  array<int, GameSetInfo>  $gameSets  by catalogue game_sets.id
     * @param  int  $unlinkedCount  set lines (owned or planned) that are not linked to the catalogue and so count for nothing
     */
    public function __construct(
        public array $items,
        public array $characteristics,
        public array $gameSets,
        public StatsSettings $settings,
        public int $unlinkedCount = 0,
    ) {}
}
