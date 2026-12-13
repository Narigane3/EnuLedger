<?php

namespace App\Jobs;

use App\Actions\Catalog\DownloadCatalogImage as DownloadCatalogImageAction;
use App\Domain\Catalog\Exceptions\CatalogRateLimited;
use App\Domain\Catalog\Exceptions\CatalogSourceUnavailable;
use App\Models\CatalogItem;
use DateTimeInterface;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Downloads one catalogue image in the background. A rate-limited call is requeued, never lost.
 */
class DownloadCatalogImage implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /** Attempts spent on an unavailable API before giving up (rate limited releases do not count). */
    public const MAX_UNAVAILABLE_ATTEMPTS = 5;

    public function __construct(public readonly int $catalogItemId) {}

    public function uniqueId(): string
    {
        return (string) $this->catalogItemId;
    }

    public function retryUntil(): DateTimeInterface
    {
        return now()->addHours(6);
    }

    public function handle(DownloadCatalogImageAction $download): void
    {
        $item = CatalogItem::query()->find($this->catalogItemId);

        if ($item === null) {
            return;
        }

        try {
            $download->handle($item);
        } catch (CatalogRateLimited $e) {
            $this->release($e->retryAfterSeconds);
        } catch (CatalogSourceUnavailable $e) {
            if ($this->attempts() >= self::MAX_UNAVAILABLE_ATTEMPTS) {
                $this->fail($e);

                return;
            }

            $this->release($e->retryAfterSeconds ?? 300);
        }
    }
}
