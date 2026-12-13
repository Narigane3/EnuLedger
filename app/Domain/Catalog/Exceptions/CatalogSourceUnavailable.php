<?php

namespace App\Domain\Catalog\Exceptions;

use RuntimeException;

/** The external API cannot be used right now (HTTP failure, circuit breaker open, daily quota spent). */
class CatalogSourceUnavailable extends RuntimeException
{
    public function __construct(string $message, public readonly ?int $retryAfterSeconds = null)
    {
        parent::__construct($message);
    }
}
