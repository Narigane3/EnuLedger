<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Characters\CharacterData;
use App\Domain\Characters\CharacterRepository;
use App\Models\Character;
use Illuminate\Support\Collection;

/**
 * Adapter: Eloquent implementation of the character port.
 */
class EloquentCharacterRepository implements CharacterRepository
{
    public function listForUser(int $userId): Collection
    {
        return Character::query()
            ->where('user_id', $userId)
            ->with(['breedClass', 'server'])
            ->orderBy('name')
            ->get();
    }

    public function create(int $userId, CharacterData $data): Character
    {
        return Character::create([
            'user_id' => $userId,
            'breed_class_id' => $data->breedClassId,
            'server_id' => $data->serverId,
            'name' => $data->name,
            'notes' => $data->notes,
        ]);
    }

    public function update(Character $character, CharacterData $data): Character
    {
        $character->update([
            'breed_class_id' => $data->breedClassId,
            'server_id' => $data->serverId,
            'name' => $data->name,
            'notes' => $data->notes,
        ]);

        return $character;
    }

    public function delete(Character $character): void
    {
        $character->delete();
    }

    public function nameExists(int $userId, int $serverId, string $name, ?int $ignoreId = null): bool
    {
        return Character::query()
            ->where('user_id', $userId)
            ->where('server_id', $serverId)
            ->whereRaw('lower(name) = ?', [mb_strtolower($name)])
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }
}
