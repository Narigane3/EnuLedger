<?php

namespace App\Actions\Sets;

use App\Domain\Sets\SetItemRepository;
use App\Domain\Stats\Events\EquipmentSetChanged;
use App\Models\SetItem;

class RemoveSetItem
{
    public function __construct(private readonly SetItemRepository $items) {}

    /** Soft delete: the item history is kept. */
    public function handle(SetItem $item): void
    {
        $setId = $item->equipment_set_id;

        $this->items->delete($item);

        event(new EquipmentSetChanged($setId, 'item.removed'));
    }
}
