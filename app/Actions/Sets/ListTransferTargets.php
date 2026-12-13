<?php

namespace App\Actions\Sets;

use App\Domain\Sets\EquipmentSetRepository;
use App\Models\EquipmentSet;
use Illuminate\Support\Collection;

class ListTransferTargets
{
    public function __construct(private readonly EquipmentSetRepository $sets) {}

    /**
     * Sets an item of $source can be transferred to: the user's other sets on the same server.
     *
     * @return Collection<int, EquipmentSet>
     */
    public function handle(EquipmentSet $source): Collection
    {
        $character = $source->character;

        return $this->sets->forUserOnServer($character->user_id, $character->server_id, $source->id);
    }
}
