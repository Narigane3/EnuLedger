<?php

namespace App\Actions\Characters;

use App\Domain\Characters\CharacterRepository;
use App\Models\Character;
use App\Models\User;
use Illuminate\Support\Collection;

class ListCharacters
{
    public function __construct(private readonly CharacterRepository $characters) {}

    /**
     * @return Collection<int, Character>
     */
    public function handle(User $user): Collection
    {
        return $this->characters->listForUser($user->id);
    }
}
