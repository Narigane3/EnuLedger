<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Catalog\CatalogUserSets;
use App\Models\EquipmentSet;
use App\Models\SetItem;
use Illuminate\Support\Collection;

class EloquentCatalogUserSets implements CatalogUserSets
{
    public function setsForUser(int $userId): Collection
    {
        return EquipmentSet::query()
            ->whereHas('character', fn ($query) => $query->where('user_id', $userId))
            ->with('character.server')
            ->get()
            ->sortBy(fn (EquipmentSet $set) => mb_strtolower($set->character->name).'|'.mb_strtolower($set->name))
            ->values();
    }

    public function findOwnedSet(int $userId, int $setId): ?EquipmentSet
    {
        return EquipmentSet::query()
            ->whereKey($setId)
            ->whereHas('character', fn ($query) => $query->where('user_id', $userId))
            ->with('character.server')
            ->first();
    }

    public function linkedCatalogItemIds(int $setId, array $catalogItemIds): array
    {
        if ($catalogItemIds === []) {
            return [];
        }

        return SetItem::query()
            ->where('equipment_set_id', $setId)
            ->whereIn('catalog_item_id', $catalogItemIds)
            ->pluck('catalog_item_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
