<?php

namespace App\Jobs;

use App\Actions\Catalog\SyncCatalog;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Background catalogue synchronisation started from the administration page. Unique: two runs can
 * never overlap (the scheduler also uses withoutOverlapping()).
 */
class SyncCatalogJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 900;

    public int $tries = 1;

    public int $uniqueFor = 3600;

    public function __construct(public readonly bool $force = false) {}

    public function uniqueId(): string
    {
        return 'catalog-sync';
    }

    public function handle(SyncCatalog $sync): void
    {
        ini_set('memory_limit', '1G');

        $sync->handle($this->force);
    }
}
