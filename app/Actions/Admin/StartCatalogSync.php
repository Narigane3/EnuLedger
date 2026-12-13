<?php

namespace App\Actions\Admin;

use App\Domain\Admin\CatalogOverview;
use App\Domain\Admin\Exceptions\CatalogSyncAlreadyRunning;
use App\Jobs\SyncCatalogJob;

class StartCatalogSync
{
    public function __construct(private readonly CatalogOverview $overview) {}

    /**
     * Queues the synchronisation: the long download never runs inside the web request.
     *
     * @throws CatalogSyncAlreadyRunning
     */
    public function handle(bool $force = false): void
    {
        if ($this->overview->isSyncRunning()) {
            throw CatalogSyncAlreadyRunning::create();
        }

        SyncCatalogJob::dispatch($force);
    }
}
