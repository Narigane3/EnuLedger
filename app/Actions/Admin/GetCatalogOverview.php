<?php

namespace App\Actions\Admin;

use App\Domain\Admin\CatalogApiStatus;
use App\Domain\Admin\CatalogOverview;

class GetCatalogOverview
{
    public function __construct(
        private readonly CatalogOverview $overview,
        private readonly CatalogApiStatus $apiStatus,
    ) {}

    /** @return array<string, mixed> */
    public function handle(): array
    {
        return [
            'syncs' => $this->overview->recentSyncs(15),
            'stats' => $this->overview->stats(),
            'running' => $this->overview->isSyncRunning(),
            'api' => [
                'callsToday' => $this->apiStatus->callsToday(),
                'callsLastHour' => $this->overview->callsLastHour(),
                'suspendedUntil' => $this->apiStatus->suspendedUntil()?->toIso8601String(),
                'breakerOpenUntil' => $this->apiStatus->breakerOpenUntil()?->toIso8601String(),
                'limits' => [
                    'perSecond' => (int) config('catalog.limiter.per_second'),
                    'perMinute' => (int) config('catalog.limiter.per_minute'),
                    'perHour' => (int) config('catalog.limiter.per_hour'),
                    'perDay' => (int) config('catalog.limiter.per_day'),
                    'maxConcurrent' => (int) config('catalog.limiter.max_concurrent'),
                ],
            ],
        ];
    }
}
