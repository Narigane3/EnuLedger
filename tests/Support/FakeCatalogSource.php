<?php

namespace Tests\Support;

use App\Domain\Catalog\CatalogSource;
use App\Domain\Catalog\Exceptions\CatalogRateLimited;
use App\Domain\Catalog\Exceptions\CatalogSourceUnavailable;

/**
 * In-memory catalogue source loaded from tests/Fixtures/catalog (real API payloads), counting calls.
 */
class FakeCatalogSource implements CatalogSource
{
    /** @var array<string, int> */
    public array $calls = ['version' => 0, 'equipment' => 0, 'sets' => 0, 'resources' => 0, 'image' => 0];

    /** @var list<string> methods that must fail */
    public array $failing = [];

    /** @var array<string, int> method => seconds to wait: the limiter refuses the first call of that method only */
    public array $rateLimitedOnce = [];

    /**
     * @param  list<array<string, mixed>>  $equipment
     * @param  list<array<string, mixed>>  $sets
     * @param  list<array<string, mixed>>  $resources
     */
    public function __construct(
        public string $version = '3.8.4.8',
        public array $equipment = [],
        public array $sets = [],
        public array $resources = [],
    ) {}

    public static function fromFixtures(string $version = '3.8.4.8'): self
    {
        return new self(
            $version,
            self::fixture('equipment')['items'],
            self::fixture('sets')['sets'],
            self::fixture('resources')['items'],
        );
    }

    /** @return array<string, mixed> */
    public static function fixture(string $name): array
    {
        return json_decode((string) file_get_contents(base_path("tests/Fixtures/catalog/$name.json")), true, 512, JSON_THROW_ON_ERROR);
    }

    public function version(): string
    {
        return $this->call('version', $this->version);
    }

    public function equipment(): array
    {
        return $this->call('equipment', $this->equipment);
    }

    public function sets(): array
    {
        return $this->call('sets', $this->sets);
    }

    public function resources(): array
    {
        return $this->call('resources', $this->resources);
    }

    public function image(string $url): string
    {
        return $this->call('image', 'png-bytes');
    }

    public function totalCalls(): int
    {
        return array_sum($this->calls);
    }

    /**
     * @template T
     *
     * @param  T  $value
     * @return T
     */
    private function call(string $method, mixed $value): mixed
    {
        $this->calls[$method]++;

        if (isset($this->rateLimitedOnce[$method])) {
            $retryAfter = $this->rateLimitedOnce[$method];
            unset($this->rateLimitedOnce[$method]);

            throw new CatalogRateLimited($retryAfter);
        }

        if (in_array($method, $this->failing, true)) {
            throw new CatalogSourceUnavailable("fake $method failure");
        }

        return $value;
    }
}
