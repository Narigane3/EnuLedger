<?php

namespace Tests\Unit\Catalog;

use App\Domain\Catalog\Exceptions\CatalogSourceUnavailable;
use App\Infrastructure\Catalog\CatalogCircuitBreaker;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CatalogCircuitBreakerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Carbon::setTestNow(Carbon::createFromTimestampUTC(1_800_000_000));
        config(['catalog.limiter.breaker_failures' => 3, 'catalog.limiter.breaker_open_seconds' => 300]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_stays_closed_below_the_failure_threshold(): void
    {
        $breaker = new CatalogCircuitBreaker;

        $breaker->recordFailure();
        $breaker->recordFailure();
        $breaker->assertClosed();

        $this->assertTrue(true);
    }

    public function test_opens_after_the_configured_consecutive_failures(): void
    {
        $breaker = new CatalogCircuitBreaker;

        foreach (range(1, 3) as $ignored) {
            $breaker->recordFailure();
        }

        try {
            $breaker->assertClosed();
            $this->fail('Expected CatalogSourceUnavailable.');
        } catch (CatalogSourceUnavailable $e) {
            $this->assertSame(300, $e->retryAfterSeconds);
        }
    }

    public function test_a_success_resets_the_failure_count(): void
    {
        $breaker = new CatalogCircuitBreaker;

        $breaker->recordFailure();
        $breaker->recordFailure();
        $breaker->recordSuccess();
        $breaker->recordFailure();
        $breaker->recordFailure();
        $breaker->assertClosed();

        $this->assertTrue(true);
    }

    public function test_closes_again_after_the_open_period(): void
    {
        $breaker = new CatalogCircuitBreaker;

        foreach (range(1, 3) as $ignored) {
            $breaker->recordFailure();
        }

        Carbon::setTestNow(now()->addSeconds(301));
        $breaker->assertClosed();

        // One more failure alone does not reopen it: the counter restarted.
        $breaker->recordFailure();
        $breaker->assertClosed();

        $this->assertTrue(true);
    }
}
