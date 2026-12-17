<?php

namespace App\Providers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Laravel\Horizon\Horizon;
use Laravel\Horizon\HorizonApplicationServiceProvider;

/** Horizon dashboard (/horizon), reserved to users holding the `admin` role in every environment. */
class HorizonServiceProvider extends HorizonApplicationServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        // Horizon lets everyone in when APP_ENV=local; the dashboard exposes job payloads, so always check the gate.
        Horizon::auth(fn (Request $request): bool => Gate::forUser($request->user())->check('viewHorizon'));
    }

    protected function gate(): void
    {
        Gate::define('viewHorizon', fn ($user = null): bool => $user?->hasRole('admin') === true);
    }
}
