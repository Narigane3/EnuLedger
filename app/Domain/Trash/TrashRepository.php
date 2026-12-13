<?php

namespace App\Domain\Trash;

use App\Models\Character;
use App\Models\EquipmentSet;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/** Port: soft-deleted characters and sets. */
interface TrashRepository
{
    /** @return Collection<int, Character> deleted characters of the user, with class and server */
    public function deletedCharacters(int $userId): Collection;

    /** @return Collection<int, EquipmentSet> deleted sets of the user whose character is NOT deleted, with the character */
    public function deletedSets(int $userId): Collection;

    public function findDeletedCharacter(int $userId, int $id): ?Character;

    public function findDeletedSet(int $userId, int $id): ?EquipmentSet;

    /**
     * Restores the character and the sets that were deleted together with it (within a few seconds).
     */
    public function restoreCharacter(Character $character): void;

    public function restoreSet(EquipmentSet $set): void;

    /**
     * Permanently deletes what was soft-deleted before $before: items, then sets, then characters.
     *
     * @return array{items: int, sets: int, characters: int}
     */
    public function purgeDeletedBefore(CarbonInterface $before): array;
}
