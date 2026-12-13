<?php

namespace App\Infrastructure\Persistence;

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
            ->with('slot')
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
}
