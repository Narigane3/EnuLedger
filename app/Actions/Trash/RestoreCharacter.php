<?php

namespace App\Actions\Trash;

use App\Domain\Characters\CharacterRepository;
use App\Domain\Characters\Exceptions\CharacterNameAlreadyUsed;
use App\Domain\Trash\TrashRepository;
use App\Models\Character;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class RestoreCharacter
{
    public function __construct(
        private readonly TrashRepository $trash,
        private readonly CharacterRepository $characters,
    ) {}

    /**
     * @throws CharacterNameAlreadyUsed when a living character took the same name on that server
     * @throws ModelNotFoundException when the character is not in the user's trash
     */
    public function handle(User $user, int $id): Character
    {
        $character = $this->trash->findDeletedCharacter($user->id, $id) ?? throw new ModelNotFoundException;

        if ($this->characters->nameExists($user->id, $character->server_id, $character->name)) {
            throw CharacterNameAlreadyUsed::forName($character->name);
        }

        DB::transaction(fn () => $this->trash->restoreCharacter($character));

        return $character;
    }
}
