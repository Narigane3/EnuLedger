<?php

namespace App\Providers;

use App\Domain\Production\PriceBookSource;
use App\Domain\Production\ProductionRepository;
use App\Domain\Production\ProfessionResolver;
use App\Domain\Production\RecipeCatalog;
use App\Infrastructure\Persistence\EloquentPriceBookSource;
use App\Infrastructure\Persistence\EloquentProductionRepository;
use App\Infrastructure\Persistence\EloquentRecipeCatalog;
use Illuminate\Support\ServiceProvider;

/** Hexagonal wiring of the production module (ports -> adapters). */
class ProductionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ProductionRepository::class, EloquentProductionRepository::class);
        $this->app->bind(RecipeCatalog::class, EloquentRecipeCatalog::class);
        $this->app->bind(PriceBookSource::class, EloquentPriceBookSource::class);
        $this->app->singleton(ProfessionResolver::class, fn () => new ProfessionResolver((array) config('professions', [])));
    }
}
