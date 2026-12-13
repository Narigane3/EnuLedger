<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Economy\LedgerSource;
use App\Models\Character;
use App\Models\EquipmentSet;
use App\Models\SetItem;
use Illuminate\Support\Collection;

class EloquentLedgerSource implements LedgerSource
{
    public function itemsForSet(EquipmentSet $set): Collection
    {
        return $set->items()->get();
    }

    public function itemsForCharacter(Character $character): Collection
    {
        return SetItem::query()
            ->whereHas('equipmentSet', fn ($query) => $query->where('character_id', $character->id))
            ->with('equipmentSet')
            ->get();
    }

    public function itemsForUser(int $userId): Collection
    {
        return SetItem::query()
            ->whereHas('equipmentSet.character', fn ($query) => $query->where('user_id', $userId))
            ->with('equipmentSet')
            ->get();
    }
}
