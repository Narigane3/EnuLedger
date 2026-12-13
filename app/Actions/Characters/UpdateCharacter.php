<?php

namespace App\Actions\Characters;

use App\Domain\Characters\CharacterData;
use App\Domain\Characters\CharacterRepository;
use App\Domain\Characters\Exceptions\CharacterNameAlreadyUsed;
use App\Models\Character;

class UpdateCharacter
{
    public function __construct(private readonly CharacterRepository $characters) {}

    /**
     * @throws CharacterNameAlreadyUsed
     */
    public function handle(Character $character, CharacterData $data): Character
    {
        if ($this->characters->nameExists($character->user_id, $data->serverId, $data->name, $character->id)) {
            throw CharacterNameAlreadyUsed::forName($data->name);
        }

        return $this->characters->update($character, $data);
    }
}
