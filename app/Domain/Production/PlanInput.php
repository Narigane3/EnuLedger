<?php

namespace App\Domain\Production;

final readonly class PlanInput
{
    /** @param list<LineInput> $lines */
    public function __construct(
        public int $quantity,
        public int $toolCost,
        public int $travelCost,
        public bool $valueHarvested,
        public array $lines,
    ) {}
}
