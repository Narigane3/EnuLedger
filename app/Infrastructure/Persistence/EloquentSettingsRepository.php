<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Economy\HdvTax;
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
}
