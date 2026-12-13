<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Trash\TrashRepository;
use App\Models\Character;
use App\Models\EquipmentSet;
use App\Models\SetItem;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class EloquentTrashRepository implements TrashRepository
{
    /** Sets deleted within this many seconds of their character are considered deleted together. */
    private const TOGETHER_SECONDS = 5;

    public function deletedCharacters(int $userId): Collection
    {
        return Character::onlyTrashed()
            ->where('user_id', $userId)
            ->with(['breedClass', 'server'])
            ->orderByDesc('deleted_at')
            ->get();
    }

    public function deletedSets(int $userId): Collection
    {
        return EquipmentSet::onlyTrashed()
            ->whereHas('character', fn ($query) => $query->where('user_id', $userId))
            ->with('character')
            ->orderByDesc('deleted_at')
            ->get();
    }

    public function findDeletedCharacter(int $userId, int $id): ?Character
    {
        return Character::onlyTrashed()->where('user_id', $userId)->whereKey($id)->first();
    }

    public function findDeletedSet(int $userId, int $id): ?EquipmentSet
    {
        return EquipmentSet::onlyTrashed()
            ->whereKey($id)
            ->whereHas('character', fn ($query) => $query->where('user_id', $userId))
            ->with('character')
            ->first();
    }

    public function restoreCharacter(Character $character): void
    {
        $deletedAt = $character->deleted_at;
        $character->restore();

        if ($deletedAt !== null) {
            EquipmentSet::onlyTrashed()
                ->where('character_id', $character->id)
                ->whereBetween('deleted_at', [
                    $deletedAt->copy()->subSeconds(self::TOGETHER_SECONDS),
                    $deletedAt->copy()->addSeconds(self::TOGETHER_SECONDS),
                ])
                ->restore();
        }
    }

    public function restoreSet(EquipmentSet $set): void
    {
        $set->restore();
    }

    public function purgeDeletedBefore(CarbonInterface $before): array
    {
        $items = SetItem::onlyTrashed()->where('deleted_at', '<', $before)->get();
        foreach ($items as $item) {
            $item->forceDelete();
        }

        $sets = EquipmentSet::onlyTrashed()->where('deleted_at', '<', $before)->get();
        foreach ($sets as $set) {
            $set->forceDelete();
        }

        $characters = Character::onlyTrashed()->where('deleted_at', '<', $before)->get();
        foreach ($characters as $character) {
            $character->forceDelete();
        }

        return ['items' => $items->count(), 'sets' => $sets->count(), 'characters' => $characters->count()];
    }
}
