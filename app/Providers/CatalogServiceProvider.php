<?php

namespace App\Providers;

use App\Domain\Catalog\CatalogSource;
use App\Infrastructure\Catalog\DofusdudeCatalogSource;
use Illuminate\Support\ServiceProvider;

/**
 * Hexagonal wiring of the catalogue module (ports -> adapters).
 */
class CatalogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CatalogSource::class, DofusdudeCatalogSource::class);
    }
}
