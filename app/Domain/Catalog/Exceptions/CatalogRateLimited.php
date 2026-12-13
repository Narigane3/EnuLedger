<?php

namespace App\Domain\Catalog\Exceptions;

use RuntimeException;

/** A rate-limiter window is full: retry after `retryAfterSeconds`. Never lose the request: requeue it. */
class CatalogRateLimited extends RuntimeException
{
    public function __construct(public readonly int $retryAfterSeconds)
    {
        parent::__construct("Catalog API rate limit reached, retry in {$retryAfterSeconds}s.");
    }
}
