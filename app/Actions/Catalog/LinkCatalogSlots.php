<?php

namespace App\Actions\Catalog;

use App\Models\CatalogItem;
use App\Models\CatalogType;
use App\Models\Slot;

/**
 * Links synced catalogue types and items to their equipment slot. The sync resolves slots when it
 * runs, so a catalogue synced before the slots were seeded has no slot on any item ("not
 * equippable"). Running this after seeding repairs it without a new sync.
 */
class LinkCatalogSlots
{
    /** @return int number of items now linked to a slot */
    public function handle(): int
    {
        $slots = Slot::query()->pluck('id', 'slug');

        foreach ((array) config('catalog.slot_map', []) as $typeName => $slug) {
            if (isset($slots[$slug])) {
                CatalogType::query()->where('name', $typeName)->update(['slot_id' => $slots[$slug]]);
            }
        }

        foreach (CatalogType::query()->whereNotNull('slot_id')->get(['id', 'slot_id']) as $type) {
            CatalogItem::query()
                ->where('catalog_type_id', $type->id)
                ->where(fn ($q) => $q->whereNull('slot_id')->orWhere('slot_id', '!=', $type->slot_id))
                ->update(['slot_id' => $type->slot_id]);
        }

        return CatalogItem::query()->whereNotNull('slot_id')->count();
    }
}
