<?php

namespace App\Actions\Economy;

use App\Domain\Economy\Exceptions\InvalidProfitabilityThresholds;
use App\Domain\Economy\ProfitabilityThresholds;
use App\Domain\Economy\SettingsRepository;
use App\Models\User;

class UpdateEconomySettings
{
    public function __construct(private readonly SettingsRepository $settings) {}

    /**
     * Saves the tax rate and/or the profitability settings; every argument is optional so a partial form works.
     * Only affects future listings and future indicators: recorded taxes are never recomputed.
     *
     * @throws InvalidProfitabilityThresholds
     */
    public function handle(User $user, ?float $taxRate = null, ?int $greenPercent = null, ?int $amberPercent = null, ?int $staleDays = null): void
    {
        $changesProfitability = $greenPercent !== null || $amberPercent !== null || $staleDays !== null;
        $current = $this->settings->economySettings($user->id);
        $thresholds = new ProfitabilityThresholds(
            $greenPercent ?? $current->thresholds->green,
            $amberPercent ?? $current->thresholds->amber,
        );

        // Validate everything before saving anything: a refused form must not change the tax rate either.
        if ($changesProfitability && $thresholds->amber > $thresholds->green) {
            throw InvalidProfitabilityThresholds::amberAboveGreen();
        }

        if ($taxRate !== null) {
            $this->settings->saveHdvTaxRate($user->id, $taxRate);
        }

        if ($changesProfitability) {
            $this->settings->saveProfitability($user->id, $thresholds, $staleDays ?? $current->staleDays);
        }
    }
}
