<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Economy\EconomySettings;
use App\Domain\Economy\HdvTax;
use App\Domain\Economy\ProfitabilityThresholds;
use App\Domain\Economy\SettingsRepository;
use App\Models\UserSetting;

class EloquentSettingsRepository implements SettingsRepository
{
    public function hdvTaxRate(int $userId): float
    {
        return UserSetting::query()->where('user_id', $userId)->value('hdv_tax_rate') ?? HdvTax::DEFAULT_RATE;
    }

    public function saveHdvTaxRate(int $userId, float $ratePercent): void
    {
        UserSetting::updateOrCreate(['user_id' => $userId], ['hdv_tax_rate' => $ratePercent]);
    }

    public function economySettings(int $userId): EconomySettings
    {
        $row = UserSetting::query()->where('user_id', $userId)->first();

        if ($row === null) {
            return new EconomySettings;
        }

        return new EconomySettings(
            $row->hdv_tax_rate,
            new ProfitabilityThresholds($row->profit_green_percent, $row->profit_amber_percent),
            $row->price_stale_days,
        );
    }

    public function saveProfitability(int $userId, ProfitabilityThresholds $thresholds, int $staleDays): void
    {
        UserSetting::updateOrCreate(['user_id' => $userId], [
            'profit_green_percent' => $thresholds->green,
            'profit_amber_percent' => $thresholds->amber,
            'price_stale_days' => $staleDays,
        ]);
    }
}
