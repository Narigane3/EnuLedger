<?php

namespace App\Infrastructure\Catalog;

use App\Domain\Catalog\CatalogSource;
use App\Domain\Catalog\Exceptions\CatalogRateLimited;
use App\Domain\Catalog\Exceptions\CatalogSourceUnavailable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

/**
 * Adapter: the public Dofusdude API. Every request goes through the circuit breaker and the shared
 * rate limiter; nothing but a generic User-Agent is sent.
 */
class DofusdudeCatalogSource implements CatalogSource
{
    public function __construct(
        private readonly CatalogRateLimiter $limiter,
        private readonly CatalogCircuitBreaker $breaker,
    ) {}

    public function version(): string
    {
        $version = $this->get($this->url('meta/version'))->json('version');

        if (! is_string($version) || $version === '') {
            throw new CatalogSourceUnavailable('Unexpected version payload from the catalog API.');
        }

        return $version;
    }

    public function equipment(): array
    {
        return $this->list($this->url($this->language().'/items/equipment/all'), 'items');
    }

    public function sets(): array
    {
        return $this->list($this->url($this->language().'/sets/all'), 'sets');
    }

    public function resources(): array
    {
        return $this->list($this->url($this->language().'/items/resources/all'), 'items');
    }

    public function image(string $url): string
    {
        $parts = parse_url($url);
        $baseHost = parse_url((string) config('catalog.source.base_url'), PHP_URL_HOST);

        if (($parts['scheme'] ?? null) !== 'https' || ! isset($parts['host']) || $parts['host'] !== $baseHost) {
            throw new InvalidArgumentException('Catalog images can only be downloaded from the catalog API host over HTTPS.');
        }

        return $this->get($url)->body();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function list(string $url, string $key): array
    {
        $items = $this->get($url)->json($key);

        if (! is_array($items)) {
            throw new CatalogSourceUnavailable("Unexpected payload from the catalog API (missing \"$key\").");
        }

        return array_values($items);
    }

    /**
     * @throws CatalogRateLimited
     * @throws CatalogSourceUnavailable
     */
    private function get(string $url): Response
    {
        $this->breaker->assertClosed();
        $this->limiter->acquire();

        try {
            $response = Http::withUserAgent((string) config('catalog.source.user_agent'))
                ->timeout((int) config('catalog.source.timeout'))
                ->get($url);
        } catch (ConnectionException $e) {
            $this->breaker->recordFailure();

            throw new CatalogSourceUnavailable('Catalog API connection failed: '.$e->getMessage());
        } finally {
            $this->limiter->release();
        }

        if ($response->status() === 429) {
            $retryAfter = (int) $response->header('Retry-After') ?: 60;
            $this->limiter->suspendFor($retryAfter);

            throw new CatalogRateLimited($retryAfter);
        }

        if ($response->serverError()) {
            $this->breaker->recordFailure();

            throw new CatalogSourceUnavailable("Catalog API error (HTTP {$response->status()}).");
        }

        if ($response->failed()) {
            throw new CatalogSourceUnavailable("Catalog API refused the request (HTTP {$response->status()}).");
        }

        $this->breaker->recordSuccess();

        return $response;
    }

    private function url(string $path): string
    {
        return rtrim((string) config('catalog.source.base_url'), '/')
            .'/'.config('catalog.source.game').'/v1/'.ltrim($path, '/');
    }

    private function language(): string
    {
        return (string) config('catalog.source.language');
    }
}
