<?php

namespace App\Domain\Stats;

/** A panoplie with its bonuses. Bonus tiers are CUMULATIVE: tier N is the total bonus when N pieces are worn. */
final readonly class GameSetInfo
{
    /**
     * @param  array<int, list<StatEffect>>  $bonuses  pieces count => effects of that tier
     * @param  list<array{catalogItemId: int, name: string, level: int}>  $pieces  every piece of the panoplie
     */
    public function __construct(
        public int $id,
        public string $name,
        public int $itemsCount,
        public array $bonuses,
        public array $pieces,
    ) {}
}
