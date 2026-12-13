<?php

namespace App\Actions\Catalog;

use App\Domain\Catalog\CatalogUserSets;
use App\Models\EquipmentSet;
use App\Models\User;

class ListUserSetsForPicker
{
    public function __construct(private readonly CatalogUserSets $sets) {}

    /**
     * The user's own sets, for the "add to a set" pickers of the catalogue pages.
     *
     * @return array<int, array{id: int, name: string, characterName: string, serverName: string}>
     */
    public function handle(User $user): array
    {
        return $this->sets->setsForUser($user->id)
            ->map(fn (EquipmentSet $set) => [
                'id' => $set->id,
                'name' => $set->name,
                'characterName' => $set->character->name,
                'serverName' => $set->character->server->name,
            ])
            ->values()
            ->all();
    }
}
