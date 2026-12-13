<?php

namespace App\Actions\Sets;

use App\Domain\Sets\EquipmentSetRepository;
use App\Models\Character;
use App\Models\EquipmentSet;
use Illuminate\Support\Collection;

class ListEquipmentSets
{
    public function __construct(private readonly EquipmentSetRepository $sets) {}

    /** @return Collection<int, EquipmentSet> */
    public function handle(Character $character): Collection
    {
        return $this->sets->forCharacter($character->id);
    }
}
