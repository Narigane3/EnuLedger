<?php

namespace App\Providers;

use App\Domain\Trading\TradingRepository;
use App\Infrastructure\Persistence\EloquentTradingRepository;
use Illuminate\Support\ServiceProvider;

/** Hexagonal wiring of the trading module (ports -> adapters). */
class TradingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(TradingRepository::class, EloquentTradingRepository::class);
    }
}
