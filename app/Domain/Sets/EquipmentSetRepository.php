<?php

namespace App\Domain\Sets;

use App\Models\Character;
use App\Models\EquipmentSet;
use Illuminate\Support\Collection;

/** Port: persistence of equipment sets. */
interface EquipmentSetRepository
{
    /** @return Collection<int, EquipmentSet> */
    public function forCharacter(int $characterId): Collection;

    public function create(Character $character, EquipmentSetData $data): EquipmentSet;

    public function update(EquipmentSet $set, EquipmentSetData $data): EquipmentSet;

    public function delete(EquipmentSet $set): void;

    /**
     * Sets of the user's characters on a server, with their character loaded.
     *
     * @return Collection<int, EquipmentSet>
     */
    public function forUserOnServer(int $userId, int $serverId, int $exceptSetId): Collection;

    public function nameExists(int $characterId, string $name, ?int $ignoreId = null): bool;
}
