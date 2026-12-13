<?php

namespace App\Domain\Production;

final readonly class PlanCost
{
    /** @param list<LineCost> $lines */
    public function __construct(
        public int $materialsPerUnit,
        public int $annexPerUnit,
        public int $unitCost,
        public int $totalCost,
        public bool $incomplete,
        public int $missingCount,
        public int $toBuyCost,
        public array $lines,
    ) {}

    /** @throws \OutOfBoundsException when the line is not part of this cost */
    public function line(int $lineId): LineCost
    {
        foreach ($this->lines as $line) {
            if ($line->lineId === $lineId) {
                return $line;
            }
        }

        throw new \OutOfBoundsException("No cost for line $lineId.");
    }
}
