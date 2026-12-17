<?php

namespace App\Actions\Sets;

use App\Domain\Sets\Exceptions\CatalogItemNotEquippable;
use App\Domain\Sets\Exceptions\ItemAlreadyInSet;
use App\Domain\Sets\Exceptions\SlotCapacityExceeded;
use App\Domain\Sets\ItemEventData;
use App\Domain\Sets\ItemEventType;
use App\Domain\Sets\ItemHistory;
use App\Domain\Sets\ItemStatus;
use App\Domain\Sets\SetItemRepository;
use App\Domain\Sets\SlotRepository;
use App\Domain\Stats\Events\EquipmentSetChanged;
use App\Models\CatalogItem;
use App\Models\EquipmentSet;
use App\Models\SetItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AddCatalogItemToSet
{
    public function __construct(
        private readonly SetItemRepository $items,
        private readonly SlotRepository $slots,
        private readonly ItemHistory $history,
    ) {}

    /**
     * Adds a catalogue item to a set as a "to buy" line. It takes the place of an empty line of its
     * slot, otherwise a new line when the slot has room. The name is copied: later catalogue changes
     * never alter an existing line (CDC F8.9).
     *
     * @param  bool  $notify  false when the caller dispatches EquipmentSetChanged itself (bulk additions)
     * @param  int|null  $lineId  the line the user searched from: when it is a line of the same slot with no
     *                            catalogue item, it is filled in place (keeping its status and prices) instead of
     *                            looking for a fully empty line, which would wrongly report a full slot
     *
     * @throws CatalogItemNotEquippable
     * @throws ItemAlreadyInSet
     * @throws SlotCapacityExceeded
     */
    public function handle(EquipmentSet $set, CatalogItem $catalogItem, ?User $actor = null, bool $notify = true, ?int $lineId = null): SetItem
    {
        $slot = $catalogItem->is_active && $catalogItem->slot_id !== null
            ? $this->slots->find($catalogItem->slot_id)
            : null;

        if ($slot === null) {
            throw CatalogItemNotEquippable::forItem($catalogItem->name);
        }

        if ($this->items->hasCatalogItem($set, $catalogItem->id)) {
            throw ItemAlreadyInSet::forItem($catalogItem->name);
        }

        $line = DB::transaction(function () use ($set, $catalogItem, $slot, $actor, $lineId) {
            $attributes = [
                'catalog_item_id' => $catalogItem->id,
                'name' => $catalogItem->name,
                'status' => ItemStatus::ToBuy,
            ];

            $target = $lineId === null ? null : $set->items()
                ->whereKey($lineId)
                ->where('slot_id', $slot->id)
                ->whereNull('catalog_item_id')
                ->first();
            $emptyLine = $target ?? $this->items->findEmptyLine($set, $slot->id);

            if ($target !== null) {
                $line = $this->items->update($target, [
                    'catalog_item_id' => $catalogItem->id,
                    'name' => $catalogItem->name,
                ]);
            } elseif ($emptyLine !== null) {
                $line = $this->items->update($emptyLine, $attributes);
            } else {
                $used = $this->items->countInSlot($set, $slot->id);

                if ($used >= $slot->max_per_set) {
                    throw SlotCapacityExceeded::forSlot($slot->name, $slot->max_per_set);
                }

                $line = $this->items->create($set, $slot->id, $used + 1, $attributes);
            }

            $this->history->record(new ItemEventData(
                $line->id,
                $actor?->id,
                ItemEventType::Created,
                to: ItemStatus::ToBuy,
                meta: ['catalog_item_id' => $catalogItem->id, 'name' => $catalogItem->name],
            ));

            return $line;
        });

        if ($notify) {
            event(new EquipmentSetChanged($set->id, 'item.added'));
        }

        return $line;
    }
}
