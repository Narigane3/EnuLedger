<?php

namespace App\Domain\Catalog;

/**
 * Port: the external game-data API. The ONLY way the application reaches it. Every call made by
 * an adapter must pass through the shared rate limiter and the circuit breaker, and must never be
 * triggered by a user request (only by `catalog:sync` and queued image downloads).
 *
 * Methods return the decoded API payload (arrays) untouched; mapping to our schema happens in the
 * sync action.
 */
interface CatalogSource
{
    /** Current game version, e.g. "3.8.4.8" (1 light call). */
    public function version(): string;

    /** @return list<array<string, mixed>> every equipment, pet, mount, dofus and trophy */
    public function equipment(): array;

    /** @return list<array<string, mixed>> every set (panoplie) with its bonuses by piece count */
    public function sets(): array;

    /** @return list<array<string, mixed>> every resource (needed for recipe ingredient names) */
    public function resources(): array;

    /** Raw bytes of an image, from an absolute URL given by the API. */
    public function image(string $url): string;
}
