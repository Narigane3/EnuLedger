<?php

namespace App\Actions\Characters;

use App\Domain\Characters\CharacterRepository;
use App\Models\Character;

class DeleteCharacter
{
    public function __construct(private readonly CharacterRepository $characters) {}

    /**
     * Soft delete: the character can be restored within the retention period (see CDC §6).
     */
    public function handle(Character $character): void
    {
        $this->characters->delete($character);
    }
}
