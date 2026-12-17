<?php

namespace App\Actions\Sets;

use App\Domain\Sets\ItemEventData;
use App\Domain\Sets\ItemEventType;
use App\Domain\Sets\ItemHistory;
use App\Domain\Sets\ItemStatus;
use App\Domain\Sets\SetItemRepository;
use App\Domain\Stats\Events\EquipmentSetChanged;
use App\Models\SetItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ClearSetItem
{
    public function __construct(
        private readonly SetItemRepository $items,
        private readonly ItemHistory $history,
    ) {}

    /**
     * Empties a line but keeps it in the set (fixed slots cannot be deleted): the item, its status,
     * prices and notes are reset. The history entry keeps track of what was removed.
     */
    public function handle(SetItem $item, ?User $actor = null): SetItem
    {
        $previous = ['catalog_item_id' => $item->catalog_item_id, 'name' => $item->name];

        $line = DB::transaction(function () use ($item, $actor, $previous) {
            $line = $this->items->update($item, [
                'catalog_item_id' => null,
                'name' => null,
                'status' => ItemStatus::ToBuy,
                'estimated_price' => null,
                'priority' => null,
                'purchase_price' => null,
                'sale_price' => null,
                'tax_rate' => null,
                'tax_paid' => 0,
                'purchased_at' => null,
                'listed_at' => null,
                'sold_at' => null,
                'notes' => null,
            ]);

            $this->history->record(new ItemEventData(
                $line->id, $actor?->id, ItemEventType::Cleared, to: ItemStatus::ToBuy, meta: $previous,
            ));

            return $line;
        });

        event(new EquipmentSetChanged($line->equipment_set_id, 'item.cleared'));

        return $line;
    }
}
