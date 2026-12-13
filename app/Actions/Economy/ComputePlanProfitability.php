<?php

namespace App\Actions\Economy;

use App\Domain\Economy\EconomySettings;
use App\Domain\Economy\ProfitabilityCalculator;
use App\Domain\Economy\SettingsRepository;
use App\Domain\Production\PlanCost;
use App\Models\ProductionPlan;

/** Profitability of a production plan: its unit cost against the expected sale price (manual or observed). */
class ComputePlanProfitability
{
    /** @var array<int, EconomySettings> settings read once per user and request (the plan list calls handle() per plan) */
    private array $settingsCache = [];

    public function __construct(
        private readonly ProfitabilityCalculator $calculator,
        private readonly SettingsRepository $settings,
    ) {}

    /**
     * @return array<string, mixed>|null null when no expected sale price is known
     */
    public function handle(ProductionPlan $plan, PlanCost $cost, ?int $expectedUnitPrice, ?string $expectedPriceSource): ?array
    {
        if ($expectedUnitPrice === null) {
            return null;
        }

        $settings = $this->settingsCache[$plan->user_id] ??= $this->settings->economySettings($plan->user_id);
        $result = $this->calculator->calculate(
            $cost->unitCost,
            $expectedUnitPrice,
            $settings->taxRate,
            $settings->thresholds,
            $plan->quantity,
            $plan->minutes > 0 ? $plan->minutes : null,
            $cost->incomplete,
        );

        return ['expectedPriceSource' => $expectedPriceSource] + $result->toArray();
    }
}
