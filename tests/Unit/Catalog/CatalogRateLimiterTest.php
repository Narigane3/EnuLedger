<?php

namespace Tests\Unit\Catalog;

use App\Domain\Catalog\Exceptions\CatalogRateLimited;
use App\Infrastructure\Catalog\CatalogRateLimiter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CatalogRateLimiterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Carbon::setTestNow(Carbon::createFromTimestampUTC(1_800_000_000 - (1_800_000_000 % 86400) + 30));

        config([
            'catalog.limiter.per_second' => 1000,
            'catalog.limiter.per_minute' => 1000,
            'catalog.limiter.per_hour' => 1000,
            'catalog.limiter.per_day' => 1000,
            'catalog.limiter.max_concurrent' => 1000,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function limiter(): CatalogRateLimiter
    {
        return new CatalogRateLimiter;
    }

    private function assertLimited(callable $call, int $expectedRetryAfter): void
    {
        try {
            $call();
            $this->fail('Expected CatalogRateLimited.');
        } catch (CatalogRateLimited $e) {
            $this->assertSame($expectedRetryAfter, $e->retryAfterSeconds);
        }
    }

    public function test_per_second_window_blocks_then_resets_next_second(): void
    {
        config(['catalog.limiter.per_second' => 2]);
        $limiter = $this->limiter();

        $limiter->acquire();
        $limiter->acquire();
        $this->assertLimited(fn () => $limiter->acquire(), 1);

        Carbon::setTestNow(now()->addSecond());
        $limiter->acquire();
        $this->assertTrue(true);
    }

    public function test_per_minute_window_reports_the_seconds_until_it_resets(): void
    {
        config(['catalog.limiter.per_minute' => 3]);
        $limiter = $this->limiter();

        foreach (range(1, 3) as $ignored) {
            $limiter->acquire();
        }

        // We are 30 seconds into the minute.
        $this->assertLimited(fn () => $limiter->acquire(), 30);

        Carbon::setTestNow(now()->addSeconds(30));
        $limiter->acquire();
        $this->assertTrue(true);
    }

    public function test_per_hour_and_per_day_windows_are_enforced(): void
    {
        config(['catalog.limiter.per_hour' => 2]);
        $limiter = $this->limiter();
        $limiter->acquire();
        $limiter->acquire();
        $this->assertLimited(fn () => $limiter->acquire(), 3600 - 30);

        Cache::flush();
        config(['catalog.limiter.per_hour' => 1000, 'catalog.limiter.per_day' => 2]);
        $limiter->acquire();
        $limiter->acquire();
        $this->assertLimited(fn () => $limiter->acquire(), 86400 - 30);
    }

    public function test_a_refused_attempt_does_not_consume_the_other_windows(): void
    {
        config(['catalog.limiter.per_second' => 1, 'catalog.limiter.per_minute' => 5]);
        $limiter = $this->limiter();

        $limiter->acquire();

        for ($i = 0; $i < 10; $i++) {
            try {
                $limiter->acquire();
            } catch (CatalogRateLimited) {
            }
        }

        $this->assertSame(1, $limiter->callsToday());
    }

    public function test_concurrency_cap_and_release(): void
    {
        config(['catalog.limiter.max_concurrent' => 2]);
        $limiter = $this->limiter();

        $limiter->acquire();
        $limiter->acquire();
        $this->assertLimited(fn () => $limiter->acquire(), 1);

        $limiter->release();
        $limiter->acquire();
        $this->assertTrue(true);
    }

    public function test_release_never_goes_below_zero(): void
    {
        config(['catalog.limiter.max_concurrent' => 1]);
        $limiter = $this->limiter();

        $limiter->release();
        $limiter->release();
        $limiter->acquire();
        $this->assertLimited(fn () => $limiter->acquire(), 1);
    }

    public function test_suspend_blocks_every_call_until_it_expires(): void
    {
        $limiter = $this->limiter();
        $limiter->suspendFor(45);

        $this->assertLimited(fn () => $limiter->acquire(), 45);

        Carbon::setTestNow(now()->addSeconds(20));
        $this->assertLimited(fn () => $limiter->acquire(), 25);

        Carbon::setTestNow(now()->addSeconds(26));
        $limiter->acquire();
        $this->assertTrue(true);
    }

    public function test_calls_today_counts_accepted_calls_only(): void
    {
        $limiter = $this->limiter();

        $this->assertSame(0, $limiter->callsToday());

        $limiter->acquire();
        $limiter->acquire();
        $limiter->acquire();

        $this->assertSame(3, $limiter->callsToday());
    }

    public function test_counters_are_shared_between_instances(): void
    {
        config(['catalog.limiter.per_minute' => 2]);

        $this->limiter()->acquire();
        $this->limiter()->acquire();

        $this->assertLimited(fn () => $this->limiter()->acquire(), 30);
    }
}
