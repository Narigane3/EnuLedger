<?php

namespace App\Actions\Import;

use App\Actions\Sets\CreateEquipmentSet;
use App\Domain\Import\Exceptions\ImportRuleViolation;
use App\Domain\Import\ImportLineData;
use App\Domain\Import\ImportStuffData;
use App\Domain\Sets\EquipmentSetData;
use App\Domain\Sets\Exceptions\SetNameAlreadyUsed;
use App\Domain\Sets\ItemEventData;
use App\Domain\Sets\ItemEventType;
use App\Domain\Sets\ItemHistory;
use App\Domain\Sets\ItemStatus;
use App\Domain\Sets\SetItemRepository;
use App\Domain\Sets\SlotRepository;
use App\Domain\Stats\Events\EquipmentSetChanged;
use App\Models\Character;
use App\Models\EquipmentSet;
use App\Models\Slot;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ImportStuff
{
    public function __construct(
        private readonly CreateEquipmentSet $createSet,
        private readonly SetItemRepository $items,
        private readonly SlotRepository $slots,
        private readonly ItemHistory $history,
    ) {}

    /**
     * Creates a set from the confirmed preview lines. This is a historical import: lines are written directly in
     * their final status (a "sold" line needs no prior "for sale" step) and the sale price is taken as is,
     * without HDV tax, so the totals match the spreadsheet.
     *
     * @throws ImportRuleViolation
     */
    public function handle(Character $character, ImportStuffData $data, ?User $actor = null): EquipmentSet
    {
        $slots = $this->slots->all()->keyBy('slug');
        $this->validate($data, $slots->all());

        $set = DB::transaction(function () use ($character, $data, $slots, $actor) {
            try {
                $set = $this->createSet->handle($character, new EquipmentSetData($data->setName));
            } catch (SetNameAlreadyUsed $e) {
                throw ImportRuleViolation::setName($e->getMessage());
            }

            $existing = $this->items->forSet($set);

            foreach ($data->lines as $line) {
                if ($line->isEmpty()) {
                    continue;
                }

                $slot = $slots[$line->slotSlug];
                $item = $existing->first(fn ($i) => $i->slot_id === $slot->id && $i->position === $line->position);

                $now = now();
                $item = $this->items->update($item, [
                    'name' => $line->name,
                    'catalog_item_id' => $line->catalogItemId,
                    'status' => $line->status,
                    'purchase_price' => $line->purchasePrice,
                    'sale_price' => $line->salePrice,
                    'tax_paid' => 0,
                    'purchased_at' => $line->status->isOwned() ? $now : null,
                    'listed_at' => in_array($line->status, [ItemStatus::ForSale, ItemStatus::Sold], true) ? $now : null,
                    'sold_at' => $line->status === ItemStatus::Sold ? $now : null,
                ]);

                $this->history->record(new ItemEventData(
                    $item->id,
                    $actor?->id,
                    ItemEventType::Created,
                    to: $line->status,
                    amount: $line->purchasePrice,
                    meta: ['imported' => true, 'source' => $line->sourceLabel ?? 'csv'],
                ));
            }

            return $set;
        });

        event(new EquipmentSetChanged($set->id, 'import'));

        return $set;
    }

    /**
     * @param  array<string, Slot>  $slots
     *
     * @throws ImportRuleViolation
     */
    private function validate(ImportStuffData $data, array $slots): void
    {
        $taken = [];

        foreach ($data->lines as $line) {
            if ($line->isEmpty()) {
                continue;
            }

            $slot = $slots[$line->slotSlug] ?? throw ImportRuleViolation::unknownSlot($line->slotSlug);

            if ($line->position < 1 || $line->position > $slot->max_per_set) {
                throw ImportRuleViolation::positionOutOfRange($slot->name, $line->position, $slot->max_per_set);
            }

            $key = $slot->id.'-'.$line->position;
            if (isset($taken[$key])) {
                throw ImportRuleViolation::placeUsedTwice($slot->name, $line->position);
            }
            $taken[$key] = true;

            $this->assertConsistent($line);
        }
    }

    private function assertConsistent(ImportLineData $line): void
    {
        if (in_array($line->status, [ItemStatus::ForSale, ItemStatus::Sold], true) && $line->salePrice === null) {
            throw ImportRuleViolation::priceRequired($line->name ?? '?', $line->status->value);
        }
    }
}
