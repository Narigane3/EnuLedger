<?php

namespace App\Actions\Catalog;

use App\Domain\Catalog\CatalogPayloadMapper;
use App\Domain\Catalog\CatalogRepository;
use App\Domain\Catalog\CatalogSource;
use App\Domain\Catalog\Exceptions\CatalogRateLimited;
use App\Models\CatalogSync;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Sleep;
use Throwable;

class SyncCatalog
{
    private const CHUNK = 500;

    public function __construct(
        private readonly CatalogSource $source,
        private readonly CatalogRepository $catalog,
    ) {}

    /**
     * Copies the game data into the local database. One light call checks the game version; the
     * three big downloads only happen when it changed (or with $force). Everything is written in a
     * single transaction, so a failure leaves the previous data untouched.
     *
     * @throws Throwable the original error, after the sync log has been marked as failed
     */
    public function handle(bool $force = false): CatalogSync
    {
        $sync = $this->catalog->beginSync();
        $calls = 0;
        $version = null;

        try {
            $version = $this->waitingForLimiter(fn () => $this->source->version());
            $calls++;

            if (! $force && $this->catalog->lastSuccessfulVersion() === $version) {
                return $this->catalog->finishSync($sync, 'skipped', $version, 0, 0, $calls);
            }

            $equipment = $this->waitingForLimiter(fn () => $this->source->equipment());
            $sets = $this->waitingForLimiter(fn () => $this->source->sets());
            $resources = $this->waitingForLimiter(fn () => $this->source->resources());
            $calls += 3;

            $counts = DB::transaction(fn () => $this->store($equipment, $sets, $resources, $version));

            return $this->catalog->finishSync($sync, 'success', $version, $counts['items'], $counts['sets'], $calls);
        } catch (Throwable $e) {
            $this->catalog->finishSync($sync, 'failed', $version, 0, 0, $calls, $e->getMessage());

            throw $e;
        }
    }

    /**
     * The sync runs in the background (scheduler / CLI), so when a limiter window is full it simply
     * waits for the window to reopen instead of failing. The limiter stays the only authority on
     * the call rate: the wait is bounded, and a suspension longer than $maxWait aborts the sync.
     *
     * @template T
     *
     * @param  callable(): T  $call
     * @return T
     *
     * @throws CatalogRateLimited
     */
    private function waitingForLimiter(callable $call, int $maxAttempts = 8, int $maxWait = 120): mixed
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return $call();
            } catch (CatalogRateLimited $e) {
                if ($attempt >= $maxAttempts || $e->retryAfterSeconds > $maxWait) {
                    throw $e;
                }

                Sleep::for(max(1, $e->retryAfterSeconds))->seconds();
            }
        }
    }

    /**
     * @param  list<array<string, mixed>>  $equipment
     * @param  list<array<string, mixed>>  $sets
     * @param  list<array<string, mixed>>  $resources
     * @return array{items: int, sets: int}
     */
    private function store(array $equipment, array $sets, array $resources, string $version): array
    {
        $mapper = new CatalogPayloadMapper(config('catalog.slot_map', []));

        $types = [];
        foreach ([...$equipment, ...$resources] as $payload) {
            if (isset($payload['type']['id'])) {
                $type = $mapper->type($payload);
                $types[$type['ankama_id']] = $type;
            }
        }
        $typeIds = $this->catalog->syncTypes(array_values($types));

        $setRows = array_map(fn (array $set) => $mapper->set($set), $sets);
        $setIds = $this->catalog->syncSets($setRows, $version);

        $written = 0;
        foreach (['equipment' => $equipment, 'resource' => $resources] as $category => $payloads) {
            foreach (array_chunk($payloads, self::CHUNK) as $chunk) {
                $written += $this->catalog->syncItems(
                    array_map(fn (array $payload) => $mapper->item($payload, $category), $chunk),
                    $typeIds,
                    $setIds,
                    $version,
                );
            }
        }

        $this->catalog->deactivateMissing($version);

        return ['items' => $written, 'sets' => count($setRows)];
    }
}
