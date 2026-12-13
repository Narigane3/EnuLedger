<?php

namespace App\Providers;

use App\Domain\Admin\CatalogApiStatus;
use App\Domain\Admin\CatalogOverview;
use App\Domain\Admin\ReferenceAdmin;
use App\Domain\Admin\UserDirectory;
use App\Domain\Trash\TrashRepository;
use App\Infrastructure\Catalog\LimiterCatalogApiStatus;
use App\Infrastructure\Persistence\EloquentCatalogOverview;
use App\Infrastructure\Persistence\EloquentReferenceAdmin;
use App\Infrastructure\Persistence\EloquentTrashRepository;
use App\Infrastructure\Persistence\EloquentUserDirectory;
use Illuminate\Support\ServiceProvider;

/** Hexagonal wiring of the administration and trash modules (ports -> adapters). */
class AdminServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(UserDirectory::class, EloquentUserDirectory::class);
        $this->app->bind(ReferenceAdmin::class, EloquentReferenceAdmin::class);
        $this->app->bind(CatalogOverview::class, EloquentCatalogOverview::class);
        $this->app->bind(CatalogApiStatus::class, LimiterCatalogApiStatus::class);
        $this->app->bind(TrashRepository::class, EloquentTrashRepository::class);
    }
}
