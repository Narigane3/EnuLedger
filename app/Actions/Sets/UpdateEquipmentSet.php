<?php

namespace App\Actions\Sets;

use App\Domain\Sets\EquipmentSetData;
use App\Domain\Sets\EquipmentSetRepository;
use App\Domain\Sets\Exceptions\SetNameAlreadyUsed;
use App\Models\EquipmentSet;

class UpdateEquipmentSet
{
    public function __construct(private readonly EquipmentSetRepository $sets) {}

    /** @throws SetNameAlreadyUsed */
    public function handle(EquipmentSet $set, EquipmentSetData $data): EquipmentSet
    {
        if ($this->sets->nameExists($set->character_id, $data->name, $set->id)) {
            throw SetNameAlreadyUsed::forName($data->name);
        }

        return $this->sets->update($set, $data);
    }
}
