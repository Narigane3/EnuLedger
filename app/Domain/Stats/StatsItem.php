<?php

namespace App\Domain\Stats;

use App\Domain\Sets\ItemStatus;

/** A set line that is linked to the catalogue, with everything the calculator needs. */
final readonly class StatsItem
{
    /**
     * @param  list<StatEffect>  $effects
     * @param  array<string, mixed>|null  $conditions  raw tree: {condition:{operator,int_value,element:{name,id}}} or {relation:'and'|'or',children:[...]}
     */
    public function __construct(
        public int $setItemId,
        public int $catalogItemId,
        public string $name,
        public int $level,
        public ?int $gameSetId,
        public ItemStatus $status,
        public array $effects = [],
        public ?array $conditions = null,
    ) {}
}
