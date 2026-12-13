<?php

namespace App\Domain\Economy;

use App\Models\Character;
use App\Models\EquipmentSet;
use App\Models\SetItem;
use Illuminate\Support\Collection;

/** Port: the item rows the ledger is computed from (non-deleted sets and items only). */
interface LedgerSource
{
    /** @return Collection<int, SetItem> */
    public function itemsForSet(EquipmentSet $set): Collection;

    /** @return Collection<int, SetItem> with equipmentSet loaded */
    public function itemsForCharacter(Character $character): Collection;

    /** @return Collection<int, SetItem> with equipmentSet loaded */
    public function itemsForUser(int $userId): Collection;
}
