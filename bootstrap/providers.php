<?php

use App\Providers\AppServiceProvider;
use App\Providers\CatalogServiceProvider;
use App\Providers\FortifyServiceProvider;
use App\Providers\StatsServiceProvider;

return [
    AppServiceProvider::class,
    CatalogServiceProvider::class,
    FortifyServiceProvider::class,
    StatsServiceProvider::class,
];
