<?php

namespace App\Domain\Production;

/** Recipes of the items that can themselves be crafted (intermediate products). */
interface RecipeLookup
{
    /** @return list<RecipeLine>|null null when the item has no recipe */
    public function recipeFor(string $itemKey): ?array;
}
