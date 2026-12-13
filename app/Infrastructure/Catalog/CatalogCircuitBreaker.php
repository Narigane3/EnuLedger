<?php

namespace App\Infrastructure\Catalog;

use App\Domain\Catalog\Exceptions\CatalogSourceUnavailable;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;

/**
 * Stops calling the API for a few minutes after repeated failures (5xx, timeouts, connection
 * errors), so a struggling service is left alone.
 */
class CatalogCircuitBreaker
{
    private const FAILURES = 'catalog:breaker:failures';

    private const OPEN_UNTIL = 'catalog:breaker:open-until';

    /**
     * @throws CatalogSourceUnavailable while the circuit is open
     */
    public function assertClosed(): void
    {
        $openUntil = (int) $this->cache()->get(self::OPEN_UNTIL, 0);
        $now = now()->getTimestamp();

        if ($openUntil > $now) {
            throw new CatalogSourceUnavailable('Catalog API circuit breaker is open.', $openUntil - $now);
        }
    }

    /** Read-only: end of the open period (0 when closed), for the administration page. */
    public function openUntilTimestamp(): int
    {
        return (int) $this->cache()->get(self::OPEN_UNTIL, 0);
    }

    public function recordFailure(): void
    {
        $cache = $this->cache();
        $cache->add(self::FAILURES, 0, 3600);

        if ((int) $cache->increment(self::FAILURES) >= (int) config('catalog.limiter.breaker_failures')) {
            $seconds = (int) config('catalog.limiter.breaker_open_seconds');

            $cache->put(self::OPEN_UNTIL, now()->getTimestamp() + $seconds, $seconds);
            $cache->forget(self::FAILURES);
        }
    }

    public function recordSuccess(): void
    {
        $this->cache()->forget(self::FAILURES);
    }

    private function cache(): Repository
    {
        return Cache::store(config('catalog.limiter.cache_store'));
    }
}
