<?php

namespace App\Actions\Characters;

use App\Domain\Characters\CharacterData;
use App\Domain\Characters\CharacterRepository;
use App\Domain\Characters\Exceptions\CharacterNameAlreadyUsed;
use App\Models\Character;
use App\Models\User;

class CreateCharacter
{
    public function __construct(private readonly CharacterRepository $characters) {}

    /**
     * @throws CharacterNameAlreadyUsed
     */
    public function handle(User $user, CharacterData $data): Character
    {
        if ($this->characters->nameExists($user->id, $data->serverId, $data->name)) {
            throw CharacterNameAlreadyUsed::forName($data->name);
        }

        return $this->characters->create($user->id, $data);
    }
}
