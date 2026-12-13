<?php

namespace App\Domain\Admin;

/** Port: read model of the catalogue administration page. */
interface CatalogOverview
{
    /** @return array<int, array<string, mixed>> the latest synchronisation runs, newest first */
    public function recentSyncs(int $limit = 15): array;

    /** @return array{items: int, resources: int, sets: int, effects: int, lastVersion: string|null, lastSuccessAt: string|null} */
    public function stats(): array;

    /** API calls recorded by the synchronisation log in the last hour. */
    public function callsLastHour(): int;

    /** A synchronisation currently running (started less than an hour ago: older ones are considered dead). */
    public function isSyncRunning(): bool;
}
