<?php

namespace App\Actions\Sets;

use App\Domain\Sets\EquipmentSetData;
use App\Domain\Sets\EquipmentSetRepository;
use App\Domain\Sets\ItemStatus;
use App\Domain\Sets\SetItemRepository;
use App\Domain\Stats\Events\EquipmentSetChanged;
use App\Models\EquipmentSet;
use Illuminate\Support\Facades\DB;

class DuplicateEquipmentSet
{
    public function __construct(
        private readonly EquipmentSetRepository $sets,
        private readonly SetItemRepository $items,
    ) {}

    /**
     * Copies the plan, not the ownership: an owned item can only be in one set, so every copied
     * line goes back to "to buy" without purchase/sale data. Names, estimated prices, priorities
     * and notes are kept.
     */
    public function handle(EquipmentSet $source): EquipmentSet
    {
        $result = DB::transaction(function () use ($source) {
            $copy = $this->sets->create(
                $source->character,
                new EquipmentSetData($this->copyName($source), $source->notes),
            );

            foreach ($this->items->forSet($source) as $item) {
                $this->items->create($copy, $item->slot_id, $item->position, [
                    'catalog_item_id' => $item->catalog_item_id,
                    'name' => $item->name,
                    'status' => ItemStatus::ToBuy,
                    'estimated_price' => $item->estimated_price ?? $item->purchase_price,
                    'priority' => $item->priority,
                    'notes' => $item->notes,
                ]);
            }

            return $copy;
        });

        event(new EquipmentSetChanged($result->id, 'set.duplicated'));

        return $result;
    }

    private function copyName(EquipmentSet $source): string
    {
        $base = $source->name.' (copie)';
        $name = $base;

        for ($i = 2; $this->sets->nameExists($source->character_id, $name); $i++) {
            $name = "$base $i";
        }

        return $name;
    }
}
