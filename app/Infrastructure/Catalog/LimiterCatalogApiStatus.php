<?php

namespace App\Infrastructure\Catalog;

use App\Domain\Admin\CatalogApiStatus;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class LimiterCatalogApiStatus implements CatalogApiStatus
{
    public function __construct(
        private readonly CatalogRateLimiter $limiter,
        private readonly CatalogCircuitBreaker $breaker,
    ) {}

    public function callsToday(): int
    {
        return $this->limiter->callsToday();
    }

    public function suspendedUntil(): ?CarbonInterface
    {
        return $this->future($this->limiter->suspendedUntilTimestamp());
    }

    public function breakerOpenUntil(): ?CarbonInterface
    {
        return $this->future($this->breaker->openUntilTimestamp());
    }

    private function future(int $timestamp): ?CarbonInterface
    {
        return $timestamp > now()->getTimestamp() ? CarbonImmutable::createFromTimestamp($timestamp) : null;
    }
}
