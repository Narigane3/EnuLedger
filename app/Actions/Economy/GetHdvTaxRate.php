<?php

namespace App\Actions\Economy;

use App\Domain\Economy\SettingsRepository;
use App\Models\User;

class GetHdvTaxRate
{
    public function __construct(private readonly SettingsRepository $settings) {}

    public function handle(User $user): float
    {
        return $this->settings->hdvTaxRate($user->id);
    }
}
