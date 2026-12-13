<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Sets\ItemStatus;
use App\Domain\Sets\SetItemRepository;
use App\Models\EquipmentSet;
use App\Models\SetItem;
use Illuminate\Support\Collection;

class EloquentSetItemRepository implements SetItemRepository
{
    public function forSet(EquipmentSet $set): Collection
    {
        return SetItem::query()
            ->where('equipment_set_id', $set->id)
            ->join('slots', 'slots.id', '=', 'set_items.slot_id')
            ->orderBy('slots.sort_order')
            ->orderBy('set_items.position')
            ->select('set_items.*')
            ->with(['slot', 'catalogItem'])
            ->get();
    }

    public function create(EquipmentSet $set, int $slotId, int $position, array $attributes = []): SetItem
    {
        return $set->items()->create([...$attributes, 'slot_id' => $slotId, 'position' => $position]);
    }

    public function countInSlot(EquipmentSet $set, int $slotId): int
    {
        return $set->items()->where('slot_id', $slotId)->count();
    }

    public function update(SetItem $item, array $attributes): SetItem
    {
        $item->update($attributes);

        return $item;
    }

    public function delete(SetItem $item): void
    {
        $item->delete();
    }

    public function hasCatalogItem(EquipmentSet $set, int $catalogItemId): bool
    {
        return $set->items()->where('catalog_item_id', $catalogItemId)->exists();
    }

    public function findEmptyLine(EquipmentSet $set, int $slotId): ?SetItem
    {
        return $set->items()
            ->where('slot_id', $slotId)
            ->whereNull('name')
            ->where('status', ItemStatus::ToBuy->value)
            ->whereNull('estimated_price')
            ->whereNull('purchase_price')
            ->whereNull('sale_price')
            ->whereNull('notes')
            ->orderBy('position')
            ->first();
    }
}
