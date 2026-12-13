<?php

namespace App\Actions\Catalog;

use App\Domain\Catalog\Exceptions\CatalogRateLimited;
use App\Domain\Catalog\Exceptions\CatalogSourceUnavailable;
use App\Models\CatalogItem;
use Closure;
use Illuminate\Support\Sleep;

/**
 * Downloads catalogue images in bulk (CLI). Every download still goes through the shared rate
 * limiter: when a window is full the run waits, and gives up when the wait is too long. Already
 * stored images are skipped, so an interrupted run simply resumes where it stopped.
 */
class PrefetchCatalogImages
{
    public function __construct(private readonly DownloadCatalogImage $download) {}

    /**
     * @param  array{category?: string|null, set?: int|null, min_level?: int|null, max_level?: int|null, limit?: int|null}  $filters
     * @param  Closure(CatalogItem): void|null  $onProgress  called after each item handled
     * @return array{downloaded: int, failed: int, remaining: int, stopped: string|null}
     */
    public function handle(array $filters = [], ?Closure $onProgress = null, int $maxWait = 120): array
    {
        $query = CatalogItem::query()
            ->whereNotNull('image_url')
            ->whereNull('image_path')
            ->when($filters['category'] ?? null, fn ($q, $category) => $q->where('category', $category))
            ->when($filters['set'] ?? null, fn ($q, $set) => $q->whereHas('gameSet', fn ($s) => $s->where('ankama_id', $set)))
            ->when($filters['min_level'] ?? null, fn ($q, $level) => $q->where('level', '>=', $level))
            ->when($filters['max_level'] ?? null, fn ($q, $level) => $q->where('level', '<=', $level))
            ->orderBy('id');

        $limit = $filters['limit'] ?? null;
        $result = ['downloaded' => 0, 'failed' => 0, 'remaining' => 0, 'stopped' => null];

        foreach ($query->lazyById(200) as $item) {
            if ($limit !== null && $limit <= $result['downloaded'] + $result['failed']) {
                $result['remaining']++;

                continue;
            }

            if ($result['stopped'] !== null) {
                $result['remaining']++;

                continue;
            }

            try {
                $this->downloadWaiting($item, $maxWait);
                $result['downloaded']++;
            } catch (CatalogRateLimited $e) {
                $result['stopped'] = "limite de l'API atteinte (reprise possible dans {$e->retryAfterSeconds}s)";
                $result['remaining']++;
            } catch (CatalogSourceUnavailable $e) {
                $result['failed']++;
            }

            if ($onProgress !== null) {
                $onProgress($item);
            }
        }

        return $result;
    }

    private function downloadWaiting(CatalogItem $item, int $maxWait): void
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                $this->download->handle($item);

                return;
            } catch (CatalogRateLimited $e) {
                if ($attempt >= 8 || $e->retryAfterSeconds > $maxWait) {
                    throw $e;
                }

                Sleep::for(max(1, $e->retryAfterSeconds))->seconds();
            }
        }
    }
}
