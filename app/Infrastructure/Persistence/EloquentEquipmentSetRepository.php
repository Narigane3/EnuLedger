<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Sets\EquipmentSetData;
use App\Domain\Sets\EquipmentSetRepository;
use App\Models\Character;
use App\Models\EquipmentSet;
use Illuminate\Support\Collection;

class EloquentEquipmentSetRepository implements EquipmentSetRepository
{
    public function forCharacter(int $characterId): Collection
    {
        return EquipmentSet::query()->where('character_id', $characterId)->orderBy('name')->get();
    }

    public function forUserOnServer(int $userId, int $serverId, int $exceptSetId): Collection
    {
        return EquipmentSet::query()
            ->whereKeyNot($exceptSetId)
            ->whereHas('character', fn ($query) => $query->where('user_id', $userId)->where('server_id', $serverId))
            ->with('character')
            ->get()
            ->sortBy([fn (EquipmentSet $a, EquipmentSet $b) => [$a->character->name, $a->name] <=> [$b->character->name, $b->name]])
            ->values();
    }

    public function create(Character $character, EquipmentSetData $data): EquipmentSet
    {
        return $character->equipmentSets()->create(['name' => $data->name, 'notes' => $data->notes]);
    }

    public function update(EquipmentSet $set, EquipmentSetData $data): EquipmentSet
    {
        $set->update(['name' => $data->name, 'notes' => $data->notes]);

        return $set;
    }

    public function delete(EquipmentSet $set): void
    {
        $set->delete();
    }

    public function nameExists(int $characterId, string $name, ?int $ignoreId = null): bool
    {
        return EquipmentSet::query()
            ->where('character_id', $characterId)
            ->whereRaw('lower(name) = ?', [mb_strtolower($name)])
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }
}
