<?php

namespace App\Domain\Economy;

/** Result of ProfitabilityCalculator for one unit of product (amounts in integer kamas). */
final readonly class Profitability
{
    public function __construct(
        public int $expectedUnitPrice,
        public float $taxRate,
        public int $taxPerUnit,
        public int $netRevenuePerUnit,
        public int $unitCost,
        public int $marginPerUnit,
        public int $marginTotal,
        public ?float $marginPercent,
        public ?int $marginPerHour,
        public ?int $breakEvenPrice,
        public Verdict $verdict,
        public ProfitabilityThresholds $thresholds,
        /** Margin per unit when the sale price / the cost moves by 10 %. */
        public int $pricePlus10,
        public int $priceMinus10,
        public int $costPlus10,
        public int $costMinus10,
        public bool $incomplete,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'expectedUnitPrice' => $this->expectedUnitPrice,
            'taxRate' => $this->taxRate,
            'taxPerUnit' => $this->taxPerUnit,
            'netRevenuePerUnit' => $this->netRevenuePerUnit,
            'unitCost' => $this->unitCost,
            'marginPerUnit' => $this->marginPerUnit,
            'marginTotal' => $this->marginTotal,
            'marginPercent' => $this->marginPercent,
            'marginPerHour' => $this->marginPerHour,
            'breakEvenPrice' => $this->breakEvenPrice,
            'verdict' => $this->verdict->value,
            'thresholds' => ['green' => $this->thresholds->green, 'amber' => $this->thresholds->amber],
            'sensitivity' => [
                'pricePlus10' => $this->pricePlus10,
                'priceMinus10' => $this->priceMinus10,
                'costPlus10' => $this->costPlus10,
                'costMinus10' => $this->costMinus10,
            ],
            'incomplete' => $this->incomplete,
        ];
    }
}
