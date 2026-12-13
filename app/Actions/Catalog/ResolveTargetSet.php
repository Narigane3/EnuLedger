<?php

namespace App\Actions\Catalog;

use App\Domain\Catalog\CatalogUserSets;
use App\Models\User;

class ResolveTargetSet
{
    public function __construct(private readonly CatalogUserSets $sets) {}

    /**
     * The set the user is currently building from the catalogue (`for_set`). A set that does not
     * exist or belongs to someone else is silently ignored.
     *
     * @return array{id: int, name: string, characterName: string}|null
     */
    public function handle(User $user, ?int $setId): ?array
    {
        if ($setId === null) {
            return null;
        }

        $set = $this->sets->findOwnedSet($user->id, $setId);

        return $set === null ? null : ['id' => $set->id, 'name' => $set->name, 'characterName' => $set->character->name];
    }

    /**
     * @param  array<int, int>  $catalogItemIds
     * @return array<int, int> those already in the set
     */
    public function alreadyInSet(int $setId, array $catalogItemIds): array
    {
        return $this->sets->linkedCatalogItemIds($setId, $catalogItemIds);
    }
}
