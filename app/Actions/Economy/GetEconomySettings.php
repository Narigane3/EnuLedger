<?php

namespace App\Actions\Economy;

use App\Domain\Economy\EconomySettings;
use App\Domain\Economy\SettingsRepository;
use App\Models\User;

class GetEconomySettings
{
    public function __construct(private readonly SettingsRepository $settings) {}

    public function handle(User $user): EconomySettings
    {
        return $this->settings->economySettings($user->id);
    }
}
