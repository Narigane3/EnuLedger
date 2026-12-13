<?php

namespace App\Actions\Sets;

use App\Domain\Sets\Exceptions\SlotCapacityExceeded;
use App\Domain\Sets\Exceptions\TransferNotAllowed;
use App\Domain\Sets\ItemEventData;
use App\Domain\Sets\ItemEventType;
use App\Domain\Sets\ItemHistory;
use App\Domain\Sets\ItemStatus;
use App\Domain\Sets\SetItemRepository;
use App\Domain\Stats\Events\EquipmentSetChanged;
use App\Models\EquipmentSet;
use App\Models\SetItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TransferSetItem
{
    public function __construct(
        private readonly SetItemRepository $items,
        private readonly ItemHistory $history,
    ) {}

    /**
     * Moves an owned item to another set of the same user and server (CDC F4.5).
     *
     * The item is moved, never copied: it keeps its purchase price, taxes and history, so its cost
     * follows it. It arrives as "bought" (it is no longer worn by, nor on sale for, the source).
     * It takes the place of an empty line of its slot in the target set, otherwise a new line if
     * the slot has room. The source set gets an empty line back so its layout stays complete.
     *
     * @throws TransferNotAllowed
     * @throws SlotCapacityExceeded
     */
    public function handle(SetItem $item, EquipmentSet $target, ?User $actor = null): SetItem
    {
        $source = $item->equipmentSet;
        $sourceCharacter = $source->character;
        $targetCharacter = $target->character;

        if ($source->id === $target->id) {
            throw TransferNotAllowed::sameSet();
        }

        if (! in_array($item->status, [ItemStatus::Bought, ItemStatus::Equipped, ItemStatus::ForSale], true)) {
            throw TransferNotAllowed::notTransferable();
        }

        if ($sourceCharacter->user_id !== $targetCharacter->user_id) {
            throw TransferNotAllowed::otherOwner();
        }

        if ($sourceCharacter->server_id !== $targetCharacter->server_id) {
            throw TransferNotAllowed::otherServer();
        }

        $slot = $item->slot;

        $result = DB::transaction(function () use ($item, $source, $target, $sourceCharacter, $targetCharacter, $slot, $actor) {
            $emptyLine = $this->items->findEmptyLine($target, $slot->id);

            if ($emptyLine !== null) {
                $position = $emptyLine->position;
                $this->items->delete($emptyLine);
            } else {
                $used = $this->items->countInSlot($target, $slot->id);

                if ($used >= $slot->max_per_set) {
                    throw SlotCapacityExceeded::forSlot($slot->name, $slot->max_per_set);
                }

                $position = $used + 1;
            }

            $sourcePosition = $item->position;
            $from = $item->status;

            if ($from === ItemStatus::ForSale) {
                $this->history->record(new ItemEventData($item->id, $actor?->id, ItemEventType::Withdrawn, $from, ItemStatus::Bought));
                $from = ItemStatus::Bought;
            }

            $item = $this->items->update($item, [
                'equipment_set_id' => $target->id,
                'position' => $position,
                'status' => ItemStatus::Bought,
                'listed_at' => null,
                'sold_at' => null,
            ]);

            $this->history->record(new ItemEventData(
                $item->id,
                $actor?->id,
                ItemEventType::Transferred,
                $from,
                ItemStatus::Bought,
                amount: $item->purchase_price,
                meta: [
                    'from_character_id' => $sourceCharacter->id,
                    'from_character' => $sourceCharacter->name,
                    'to_character_id' => $targetCharacter->id,
                    'to_character' => $targetCharacter->name,
                    'from_set_id' => $source->id,
                    'from_set' => $source->name,
                    'to_set_id' => $target->id,
                    'to_set' => $target->name,
                ],
            ));

            $this->items->create($source, $slot->id, $sourcePosition, ['status' => ItemStatus::ToBuy]);

            return $item;
        });

        event(new EquipmentSetChanged($source->id, 'item.transferred'));
        event(new EquipmentSetChanged($target->id, 'item.transferred'));

        return $result;
    }
}
