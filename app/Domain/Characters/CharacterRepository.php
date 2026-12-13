<?php

namespace App\Domain\Characters;

use App\Models\Character;
use Illuminate\Support\Collection;

/**
 * Port: persistence of characters. The adapter lives in App\Infrastructure\Persistence.
 */
interface CharacterRepository
{
    /**
     * @return Collection<int, Character>
     */
    public function listForUser(int $userId): Collection;

    public function create(int $userId, CharacterData $data): Character;

    public function update(Character $character, CharacterData $data): Character;

    public function delete(Character $character): void;

    /**
     * Case-insensitive check among the user's non-deleted characters of a server.
     */
    public function nameExists(int $userId, int $serverId, string $name, ?int $ignoreId = null): bool;
}
