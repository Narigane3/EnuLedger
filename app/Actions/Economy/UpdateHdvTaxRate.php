<?php

namespace App\Actions\Economy;

use App\Domain\Economy\SettingsRepository;
use App\Models\User;

class UpdateHdvTaxRate
{
    public function __construct(private readonly SettingsRepository $settings) {}

    /** Only affects future listings: taxes already recorded on items are never recomputed. */
    public function handle(User $user, float $ratePercent): void
    {
        $this->settings->saveHdvTaxRate($user->id, $ratePercent);
    }
}
