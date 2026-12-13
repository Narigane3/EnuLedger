<?php

namespace App\Infrastructure\Catalog;

use App\Domain\Catalog\Exceptions\CatalogRateLimited;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;

/**
 * The single, shared limiter of every call to the external API (web, queue and scheduler share
 * the same cache counters). Fixed windows per second / minute / hour / day plus a cap on
 * concurrent calls. A refused attempt never consumes budget.
 */
class CatalogRateLimiter
{
    private const WINDOWS = ['per_second' => 1, 'per_minute' => 60, 'per_hour' => 3600, 'per_day' => 86400];

    private const SUSPENDED = 'catalog:limiter:suspended-until';

    private const CONCURRENT = 'catalog:limiter:concurrent';

    /** Safety net: a crashed worker cannot block the concurrency slots forever. */
    private const CONCURRENT_TTL = 120;

    /**
     * @throws CatalogRateLimited
     */
    public function acquire(): void
    {
        $cache = $this->cache();
        $now = now()->getTimestamp();

        $suspendedUntil = (int) $cache->get(self::SUSPENDED, 0);
        if ($suspendedUntil > $now) {
            throw new CatalogRateLimited($suspendedUntil - $now);
        }

        $incremented = [];

        foreach (self::WINDOWS as $name => $seconds) {
            $limit = (int) config("catalog.limiter.$name");
            $bucket = intdiv($now, $seconds);
            $key = $this->windowKey($name, $bucket);

            $cache->add($key, 0, $seconds + 5);
            $count = (int) $cache->increment($key);

            if ($limit > 0 && $count > $limit) {
                $cache->decrement($key);
                $this->rollback($incremented);

                throw new CatalogRateLimited(max(1, ($bucket + 1) * $seconds - $now));
            }

            $incremented[] = $key;
        }

        $max = (int) config('catalog.limiter.max_concurrent');
        if ($max > 0) {
            $cache->add(self::CONCURRENT, 0, self::CONCURRENT_TTL);

            if ((int) $cache->increment(self::CONCURRENT) > $max) {
                $cache->decrement(self::CONCURRENT);
                $this->rollback($incremented);

                throw new CatalogRateLimited(1);
            }
        }
    }

    /** Frees the concurrency slot taken by acquire(). */
    public function release(): void
    {
        $cache = $this->cache();

        if ((int) $cache->get(self::CONCURRENT, 0) > 0) {
            $cache->decrement(self::CONCURRENT);
        }
    }

    /** Blocks every call for a while (the API answered 429 / Retry-After). */
    public function suspendFor(int $seconds): void
    {
        $seconds = max(1, $seconds);

        $this->cache()->put(self::SUSPENDED, now()->getTimestamp() + $seconds, $seconds);
    }

    /** Calls made today (UTC day bucket), for the synchronisation log. */
    public function callsToday(): int
    {
        $bucket = intdiv(now()->getTimestamp(), self::WINDOWS['per_day']);

        return (int) $this->cache()->get($this->windowKey('per_day', $bucket), 0);
    }

    /** Read-only: end of the current suspension (0 when none), for the administration page. */
    public function suspendedUntilTimestamp(): int
    {
        return (int) $this->cache()->get(self::SUSPENDED, 0);
    }

    /** @param list<string> $keys */
    private function rollback(array $keys): void
    {
        foreach ($keys as $key) {
            $this->cache()->decrement($key);
        }
    }

    private function windowKey(string $name, int $bucket): string
    {
        return "catalog:limiter:$name:$bucket";
    }

    private function cache(): Repository
    {
        return Cache::store(config('catalog.limiter.cache_store'));
    }
}
