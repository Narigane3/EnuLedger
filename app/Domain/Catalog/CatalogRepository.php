<?php

namespace App\Domain\Catalog;

use App\Models\CatalogSync;

/**
 * Port: write side of the local catalogue copy and its sync log.
 *
 * @phpstan-import-type TypeRow from CatalogPayloadMapper
 * @phpstan-import-type SetRow from CatalogPayloadMapper
 * @phpstan-import-type ItemRow from CatalogPayloadMapper
 */
interface CatalogRepository
{
    public function lastSuccessfulVersion(): ?string;

    public function beginSync(): CatalogSync;

    public function finishSync(CatalogSync $sync, string $status, ?string $version, int $items, int $sets, int $apiCalls, ?string $error = null): CatalogSync;

    /**
     * @param  list<TypeRow>  $types
     * @return array<int, int> ankama type id => local id
     */
    public function syncTypes(array $types): array;

    /**
     * Upserts the sets and replaces their bonuses.
     *
     * @param  list<SetRow>  $sets
     * @return array<int, int> ankama set id => local id
     */
    public function syncSets(array $sets, string $version): array;

    /**
     * Upserts a chunk of items and replaces their effects. Returns the number of items written.
     *
     * @param  list<ItemRow>  $items
     * @param  array<int, int>  $typeIds  ankama type id => local id
     * @param  array<int, int>  $setIds  ankama set id => local id
     */
    public function syncItems(array $items, array $typeIds, array $setIds, string $version): int;

    /** Marks as inactive every item and set not seen in $version. */
    public function deactivateMissing(string $version): void;
}
