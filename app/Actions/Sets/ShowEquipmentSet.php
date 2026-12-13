<?php

namespace App\Actions\Sets;

use App\Domain\Sets\SetItemRepository;
use App\Domain\Sets\SlotRepository;
use App\Models\EquipmentSet;
use App\Models\SetItem;
use App\Models\Slot;
use Illuminate\Support\Collection;

class ShowEquipmentSet
{
    public function __construct(
        private readonly SetItemRepository $items,
        private readonly SlotRepository $slots,
    ) {}

    /**
     * Everything the set page needs: its lines and the free capacity of each slot.
     *
     * @return array{items: Collection<int, SetItem>, slots: array<int, array{slot: Slot, free: int}>}
     */
    public function handle(EquipmentSet $set): array
    {
        $items = $this->items->forSet($set);
        $used = $items->countBy('slot_id');

        return [
            'items' => $items,
            'slots' => $this->slots->all()
                ->map(fn (Slot $slot) => ['slot' => $slot, 'free' => max(0, $slot->max_per_set - ($used[$slot->id] ?? 0))])
                ->values()
                ->all(),
        ];
    }
}
