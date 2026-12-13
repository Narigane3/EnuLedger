<?php

namespace App\Domain\Economy;

/** Port: per-user economic settings. */
interface SettingsRepository
{
    /** Percent, e.g. 2.0. Falls back to HdvTax::DEFAULT_RATE when the user never set it. */
    public function hdvTaxRate(int $userId): float;

    public function saveHdvTaxRate(int $userId, float $ratePercent): void;

    /** Tax rate, profitability thresholds and stale-price delay; defaults when the user never set them. */
    public function economySettings(int $userId): EconomySettings;

    public function saveProfitability(int $userId, ProfitabilityThresholds $thresholds, int $staleDays): void;
}
