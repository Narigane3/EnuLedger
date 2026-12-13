<?php

namespace Tests\Feature\Catalog;

use App\Domain\Catalog\CatalogSource;
use App\Domain\Catalog\Exceptions\CatalogRateLimited;
use App\Domain\Catalog\Exceptions\CatalogSourceUnavailable;
use App\Infrastructure\Catalog\CatalogRateLimiter;
use App\Infrastructure\Catalog\DofusdudeCatalogSource;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Tests\TestCase;

class DofusdudeCatalogSourceTest extends TestCase
{
    private const BASE = 'https://api.dofusdu.de/dofus3/v1';

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config([
            'catalog.limiter.per_second' => 1000,
            'catalog.limiter.per_minute' => 1000,
            'catalog.limiter.per_hour' => 1000,
            'catalog.limiter.per_day' => 1000,
            'catalog.limiter.max_concurrent' => 10,
            'catalog.limiter.breaker_failures' => 5,
        ]);
    }

    /** @return array<string, mixed> */
    private function fixture(string $name): array
    {
        return json_decode((string) file_get_contents(base_path("tests/Fixtures/catalog/$name.json")), true, flags: JSON_THROW_ON_ERROR);
    }

    private function fakeApi(): void
    {
        Http::fake([
            self::BASE.'/meta/version' => Http::response($this->fixture('version')),
            self::BASE.'/fr/items/equipment/all' => Http::response($this->fixture('equipment')),
            self::BASE.'/fr/sets/all' => Http::response($this->fixture('sets')),
            self::BASE.'/fr/items/resources/all' => Http::response($this->fixture('resources')),
            self::BASE.'/img/*' => Http::response('PNG-BYTES'),
        ]);
    }

    private function source(): DofusdudeCatalogSource
    {
        return app(DofusdudeCatalogSource::class);
    }

    public function test_the_port_is_bound_to_the_dofusdude_adapter(): void
    {
        $this->assertInstanceOf(DofusdudeCatalogSource::class, app(CatalogSource::class));
    }

    public function test_it_reads_the_four_datasets_from_the_expected_urls(): void
    {
        $this->fakeApi();
        $source = $this->source();

        $this->assertSame('3.8.4.8', $source->version());
        $this->assertCount(count($this->fixture('equipment')['items']), $source->equipment());
        $this->assertCount(count($this->fixture('sets')['sets']), $source->sets());
        $this->assertCount(count($this->fixture('resources')['items']), $source->resources());

        $urls = collect(Http::recorded())->map(fn (array $pair) => $pair[0]->url())->all();
        $this->assertSame([
            self::BASE.'/meta/version',
            self::BASE.'/fr/items/equipment/all',
            self::BASE.'/fr/sets/all',
            self::BASE.'/fr/items/resources/all',
        ], $urls);
    }

    public function test_it_only_sends_a_generic_user_agent(): void
    {
        $this->fakeApi();

        $this->source()->version();

        Http::assertSent(function (Request $request) {
            return $request->header('User-Agent') === [config('catalog.source.user_agent')]
                && ! $request->hasHeader('Authorization')
                && ! $request->hasHeader('Cookie')
                && ! str_contains($request->url(), '@')
                && ! str_contains(json_encode($request->headers()), (string) config('app.url'));
        });
    }

    public function test_a_payload_without_the_expected_key_is_refused(): void
    {
        Http::fake([self::BASE.'/fr/items/equipment/all' => Http::response(['unexpected' => true])]);

        $this->expectException(CatalogSourceUnavailable::class);
        $this->source()->equipment();
    }

    public function test_a_429_suspends_the_limiter_and_later_calls_are_not_sent(): void
    {
        Http::fake([self::BASE.'/meta/version' => Http::response('', 429, ['Retry-After' => '30'])]);
        $source = $this->source();

        try {
            $source->version();
            $this->fail('Expected CatalogRateLimited.');
        } catch (CatalogRateLimited $e) {
            $this->assertSame(30, $e->retryAfterSeconds);
        }

        try {
            $source->version();
            $this->fail('Expected CatalogRateLimited.');
        } catch (CatalogRateLimited $e) {
            $this->assertLessThanOrEqual(30, $e->retryAfterSeconds);
        }

        Http::assertSentCount(1);
    }

    public function test_a_429_without_retry_after_waits_a_minute(): void
    {
        Http::fake([self::BASE.'/meta/version' => Http::response('', 429)]);

        try {
            $this->source()->version();
            $this->fail('Expected CatalogRateLimited.');
        } catch (CatalogRateLimited $e) {
            $this->assertSame(60, $e->retryAfterSeconds);
        }
    }

    public function test_five_server_errors_open_the_circuit_breaker(): void
    {
        Http::fake([self::BASE.'/meta/version' => Http::response('boom', 503)]);
        $source = $this->source();

        foreach (range(1, 5) as $ignored) {
            try {
                $source->version();
                $this->fail('Expected CatalogSourceUnavailable.');
            } catch (CatalogSourceUnavailable) {
            }
        }

        try {
            $source->version();
            $this->fail('Expected CatalogSourceUnavailable.');
        } catch (CatalogSourceUnavailable $e) {
            $this->assertSame((int) config('catalog.limiter.breaker_open_seconds'), $e->retryAfterSeconds);
        }

        Http::assertSentCount(5);
    }

    public function test_connection_errors_count_as_breaker_failures(): void
    {
        config(['catalog.limiter.breaker_failures' => 2]);
        $attempts = 0;
        Http::fake(function () use (&$attempts) {
            $attempts++;

            throw new ConnectionException('timeout');
        });
        $source = $this->source();

        foreach (range(1, 3) as $ignored) {
            try {
                $source->version();
                $this->fail('Expected CatalogSourceUnavailable.');
            } catch (CatalogSourceUnavailable) {
            }
        }

        // The third call was refused by the open breaker without reaching the network.
        $this->assertSame(2, $attempts);
    }

    public function test_a_client_error_fails_the_call_but_not_the_breaker(): void
    {
        config(['catalog.limiter.breaker_failures' => 2]);
        Http::fake([self::BASE.'/meta/version' => Http::response('nope', 404)]);
        $source = $this->source();

        foreach (range(1, 4) as $ignored) {
            try {
                $source->version();
                $this->fail('Expected CatalogSourceUnavailable.');
            } catch (CatalogSourceUnavailable $e) {
                $this->assertNull($e->retryAfterSeconds);
            }
        }

        Http::assertSentCount(4);
    }

    public function test_images_are_only_downloaded_from_the_api_host_over_https(): void
    {
        $this->fakeApi();
        $source = $this->source();

        $this->assertSame('PNG-BYTES', $source->image(self::BASE.'/img/item/6007-64.png'));

        foreach (['https://evil.example.com/a.png', 'http://api.dofusdu.de/dofus3/v1/img/a.png', 'file:///etc/passwd', '//api.dofusdu.de/a.png'] as $url) {
            try {
                $source->image($url);
                $this->fail("Expected InvalidArgumentException for $url");
            } catch (InvalidArgumentException) {
            }
        }

        Http::assertSentCount(1);
    }

    public function test_a_burst_of_calls_never_exceeds_the_per_minute_limit(): void
    {
        config(['catalog.limiter.per_minute' => 10]);
        $this->fakeApi();
        $source = $this->source();

        $accepted = 0;
        $limited = 0;

        for ($i = 0; $i < 100; $i++) {
            try {
                $source->version();
                $accepted++;
            } catch (CatalogRateLimited) {
                $limited++;
            }
        }

        $this->assertSame(10, $accepted);
        $this->assertSame(90, $limited);
        Http::assertSentCount(10);
        $this->assertSame(10, app(CatalogRateLimiter::class)->callsToday());
    }

    public function test_the_concurrency_slot_is_released_after_each_call(): void
    {
        config(['catalog.limiter.max_concurrent' => 1]);
        Http::fake([self::BASE.'/meta/version' => Http::response('boom', 500)]);
        $source = $this->source();

        foreach (range(1, 3) as $ignored) {
            try {
                $source->version();
            } catch (CatalogSourceUnavailable $e) {
                $this->assertStringContainsString('HTTP 500', $e->getMessage());
            }
        }

        Http::assertSentCount(3);
    }
}
