<?php

namespace App\Actions\Sets;

use App\Domain\Sets\Exceptions\SlotLineNotRemovable;
use App\Domain\Sets\SetItemRepository;
use App\Domain\Stats\Events\EquipmentSetChanged;
use App\Models\SetItem;

class RemoveSetItem
{
    public function __construct(private readonly SetItemRepository $items) {}

    /** Slots whose lines are part of every stuff and cannot be removed (CDC F3.3). */
    public const FIXED_SLOTS = ['hat', 'cloak', 'amulet', 'ring', 'belt', 'boots', 'shield'];

    /**
     * Soft delete: the item history is kept.
     *
     * @throws SlotLineNotRemovable
     */
    public function handle(SetItem $item): void
    {
        if (in_array($item->slot->slug, self::FIXED_SLOTS, true)) {
            throw SlotLineNotRemovable::forSlot($item->slot->name);
        }

        $setId = $item->equipment_set_id;

        $this->items->delete($item);

        event(new EquipmentSetChanged($setId, 'item.removed'));
    }
}
