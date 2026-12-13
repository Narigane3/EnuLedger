<?php

namespace App\Providers;

use App\Domain\Stats\DefaultSetStatsCalculator;
use App\Domain\Stats\Ports\SetCharacteristicRepository;
use App\Domain\Stats\Ports\SetStatsSource;
use App\Domain\Stats\Ports\SnapshotRepository;
use App\Domain\Stats\SetStatsCalculator;
use App\Infrastructure\Persistence\EloquentSetCharacteristicRepository;
use App\Infrastructure\Persistence\EloquentSetStatsSource;
use App\Infrastructure\Persistence\EloquentSnapshotRepository;
use Illuminate\Support\ServiceProvider;

/**
 * Hexagonal wiring of the set statistics module (ports -> adapters, pure calculator).
 */
class StatsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SetStatsCalculator::class, DefaultSetStatsCalculator::class);
        $this->app->bind(SetStatsSource::class, EloquentSetStatsSource::class);
        $this->app->bind(SetCharacteristicRepository::class, EloquentSetCharacteristicRepository::class);
        $this->app->bind(SnapshotRepository::class, EloquentSnapshotRepository::class);
    }
}
