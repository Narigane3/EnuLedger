<?php

use App\Providers\AdminServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\CatalogServiceProvider;
use App\Providers\FortifyServiceProvider;
use App\Providers\HorizonServiceProvider;
use App\Providers\ProductionServiceProvider;
use App\Providers\StatsServiceProvider;
use App\Providers\TradingServiceProvider;

return [
    AdminServiceProvider::class,
    AppServiceProvider::class,
    CatalogServiceProvider::class,
    FortifyServiceProvider::class,
    HorizonServiceProvider::class,
    ProductionServiceProvider::class,
    StatsServiceProvider::class,
    TradingServiceProvider::class,
];
