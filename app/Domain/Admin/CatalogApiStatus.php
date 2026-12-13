<?php

namespace App\Domain\Admin;

use Carbon\CarbonInterface;

/** Port: read-only view of the shared limiter and circuit breaker of the external API. */
interface CatalogApiStatus
{
    public function callsToday(): int;

    public function suspendedUntil(): ?CarbonInterface;

    public function breakerOpenUntil(): ?CarbonInterface;
}
