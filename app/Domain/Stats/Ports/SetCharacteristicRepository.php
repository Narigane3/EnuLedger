<?php

namespace App\Domain\Stats\Ports;

use App\Domain\Stats\CharacteristicInput;
use App\Models\EquipmentSet;

/** Port: points typed by the user for a set. */
interface SetCharacteristicRepository
{
    /** @return list<CharacteristicInput> */
    public function forSet(EquipmentSet $set): array;

    /** @param list<CharacteristicInput> $characteristics replaces every row of the set */
    public function replaceForSet(EquipmentSet $set, array $characteristics): void;
}
