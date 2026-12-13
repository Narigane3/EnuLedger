<?php

namespace App\Domain\Catalog;

use App\Models\CatalogItem;
use App\Models\GameSet;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/** Port: read side of the local catalogue (search, filters, detail). Never calls the external API. */
interface CatalogQuery
{
    /** @return LengthAwarePaginator<int, CatalogItem> active equipment, with type, slot, set and effects loaded */
    public function search(CatalogSearchCriteria $criteria): LengthAwarePaginator;

    /** @return array<int, array{slug: string, name: string}> slots having at least one active item */
    public function slotsWithItems(): array;

    /** @return array<int, array{id: int, name: string, slot: string|null}> */
    public function typesWithItems(): array;

    /** @return array<int, string> stat names present on effects, most used first */
    public function statNames(): array;

    /** Changes whenever a sync succeeded: used to key the cached filter options. */
    public function optionsVersion(): string;

    public function findSet(int $id): ?GameSet;

    /** @return array<int, array{id: int, name: string, level: int}> */
    public function searchSets(string $query, int $limit = 10): array;

    /** Item with type, slot, effects and set (with bonuses) loaded. */
    public function findItem(int $id): ?CatalogItem;

    /**
     * @param  list<int>  $ankamaIds
     * @return Collection<int, CatalogItem> keyed by ankama id
     */
    public function findByAnkamaIds(string $category, array $ankamaIds): Collection;

    /**
     * @param  list<int>  $ids
     * @return Collection<int, CatalogItem> active items with type, slot, set and effects loaded, keyed by id
     */
    public function findManyItems(array $ids): Collection;

    /**
     * Active equipment whose normalized name is exactly this one (see CatalogPayloadMapper::searchName), slot loaded.
     *
     * @return Collection<int, CatalogItem>
     */
    public function findActiveEquipmentByName(string $name): Collection;

    /** @return Collection<int, CatalogItem> active pieces of a set, by slot order then level, with type and slot */
    public function setPiecesBySlot(GameSet $set): Collection;

    /** @return Collection<int, CatalogItem> active pieces of a set, by level then name */
    public function setPieces(GameSet $set): Collection;

    /**
     * Active items of ANY category (equipment, resources) whose name matches every word, best match first.
     *
     * @param  string|null  $slot  slug of an equipment slot: only items that fit it
     * @return Collection<int, CatalogItem>
     */
    public function searchTradable(string $query, int $limit = 10, ?string $slot = null): Collection;

    /** An active item of any category, without relations. */
    public function findTradable(int $id): ?CatalogItem;
}
