<?php

namespace App\Domain\Catalog;

use App\Models\EquipmentSet;
use Illuminate\Support\Collection;

/** Port: what the catalogue pages need to know about the user's own equipment sets. */
interface CatalogUserSets
{
    /** @return Collection<int, EquipmentSet> non-deleted sets with character and server loaded, by character then set name */
    public function setsForUser(int $userId): Collection;

    /** The set, only when it belongs to the user (and is not deleted). */
    public function findOwnedSet(int $userId, int $setId): ?EquipmentSet;

    /**
     * @param  array<int, int>  $catalogItemIds
     * @return array<int, int> those of the ids already linked to a line of the set
     */
    public function linkedCatalogItemIds(int $setId, array $catalogItemIds): array;
}
