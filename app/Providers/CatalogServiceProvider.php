<?php

namespace App\Providers;

use App\Domain\Catalog\CatalogQuery;
use App\Domain\Catalog\CatalogRepository;
use App\Domain\Catalog\CatalogSource;
use App\Domain\Catalog\CatalogUserSets;
use App\Infrastructure\Catalog\DofusdudeCatalogSource;
use App\Infrastructure\Persistence\EloquentCatalogQuery;
use App\Infrastructure\Persistence\EloquentCatalogRepository;
use App\Infrastructure\Persistence\EloquentCatalogUserSets;
use Illuminate\Support\ServiceProvider;

/**
 * Hexagonal wiring of the catalogue module (ports -> adapters).
 */
class CatalogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CatalogSource::class, DofusdudeCatalogSource::class);
        $this->app->bind(CatalogRepository::class, EloquentCatalogRepository::class);
        $this->app->bind(CatalogQuery::class, EloquentCatalogQuery::class);
        $this->app->bind(CatalogUserSets::class, EloquentCatalogUserSets::class);
    }
}
