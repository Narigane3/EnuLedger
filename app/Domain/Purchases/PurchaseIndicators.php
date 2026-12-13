<?php

namespace App\Domain\Purchases;

final readonly class PurchaseIndicators
{
    public function __construct(
        public int $estimatedCost,
        public int $unpricedCount,
        public ?int $budget,
        public ?int $remainingToFund,
        public int $theoreticalInflow,
        public ?int $remainingToFundAfterSales,
        public ?int $budgetLeft,
    ) {}

    /** @return array<string, int|null> */
    public function toArray(): array
    {
        return [
            'estimatedCost' => $this->estimatedCost,
            'unpricedCount' => $this->unpricedCount,
            'budget' => $this->budget,
            'remainingToFund' => $this->remainingToFund,
            'theoreticalInflow' => $this->theoreticalInflow,
            'remainingToFundAfterSales' => $this->remainingToFundAfterSales,
            'budgetLeft' => $this->budgetLeft,
        ];
    }
}
