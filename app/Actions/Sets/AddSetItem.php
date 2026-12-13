<?php

namespace App\Actions\Sets;

use App\Domain\Sets\Exceptions\SlotCapacityExceeded;
use App\Domain\Sets\ItemEventData;
use App\Domain\Sets\ItemEventType;
use App\Domain\Sets\ItemHistory;
use App\Domain\Sets\ItemStatus;
use App\Domain\Sets\SetItemRepository;
use App\Domain\Sets\SlotRepository;
use App\Domain\Stats\Events\EquipmentSetChanged;
use App\Models\EquipmentSet;
use App\Models\SetItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AddSetItem
{
    public function __construct(
        private readonly SetItemRepository $items,
        private readonly SlotRepository $slots,
        private readonly ItemHistory $history,
    ) {}

    /** @throws SlotCapacityExceeded */
    public function handle(EquipmentSet $set, int $slotId, ?User $actor = null): SetItem
    {
        $slot = $this->slots->find($slotId) ?? throw new InvalidArgumentException("Unknown slot $slotId");
        $used = $this->items->countInSlot($set, $slot->id);

        if ($used >= $slot->max_per_set) {
            throw SlotCapacityExceeded::forSlot($slot->name, $slot->max_per_set);
        }

        $result = DB::transaction(function () use ($set, $slot, $used, $actor) {
            $item = $this->items->create($set, $slot->id, $used + 1, ['status' => ItemStatus::ToBuy]);

            $this->history->record(new ItemEventData($item->id, $actor?->id, ItemEventType::Created, to: ItemStatus::ToBuy));

            return $item;
        });

        event(new EquipmentSetChanged($set->id, 'item.added'));

        return $result;
    }
}
