<?php

namespace App\Actions\Sets;

use App\Domain\Sets\EquipmentSetData;
use App\Domain\Sets\EquipmentSetRepository;
use App\Domain\Sets\Exceptions\SetNameAlreadyUsed;
use App\Domain\Sets\ItemStatus;
use App\Domain\Sets\SetItemRepository;
use App\Domain\Sets\SlotRepository;
use App\Models\Character;
use App\Models\EquipmentSet;
use Illuminate\Support\Facades\DB;

class CreateEquipmentSet
{
    public function __construct(
        private readonly EquipmentSetRepository $sets,
        private readonly SetItemRepository $items,
        private readonly SlotRepository $slots,
    ) {}

    /**
     * Creates the set pre-filled with one empty line per slot place
     * (9 equipment slots, pet/mount, 6 dofus: CDC F3.3).
     *
     * @throws SetNameAlreadyUsed
     */
    public function handle(Character $character, EquipmentSetData $data): EquipmentSet
    {
        if ($this->sets->nameExists($character->id, $data->name)) {
            throw SetNameAlreadyUsed::forName($data->name);
        }

        return DB::transaction(function () use ($character, $data) {
            $set = $this->sets->create($character, $data);

            foreach ($this->slots->all() as $slot) {
                for ($position = 1; $position <= $slot->max_per_set; $position++) {
                    $this->items->create($set, $slot->id, $position, ['status' => ItemStatus::ToBuy]);
                }
            }

            return $set;
        });
    }
}
