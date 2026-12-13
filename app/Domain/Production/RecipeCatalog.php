<?php

namespace App\Domain\Production;

use App\Models\CatalogItem;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/** Port: read access to the catalogue for crafting (recipes, ingredient names, browsing). */
interface RecipeCatalog
{
    public function findItem(int $id): ?CatalogItem;

    /**
     * @param  list<int>  $ids
     * @return Collection<int, CatalogItem> the active equipment among $ids that has a recipe, with its type
     */
    public function itemsWithRecipe(array $ids): Collection;

    /**
     * Ingredients of recipes resolved to catalogue rows.
     *
     * @param  list<array<string, mixed>>  $refs  recipe lines: item_subtype, item_ankama_id
     * @return array<string, CatalogItem> keyed "subtype:ankamaId"
     */
    public function ingredients(array $refs): array;

    /**
     * @param  list<string>  $typeNames  restrict to these catalogue types (empty = no restriction)
     * @param  list<string>  $excludeTypeNames  exclude these types (the "other" profession)
     * @return LengthAwarePaginator<int, CatalogItem> active equipment with a recipe, with their type
     */
    public function browse(array $typeNames, array $excludeTypeNames, ?string $query, ?int $levelMin, ?int $levelMax, int $perPage = 24): LengthAwarePaginator;

    /** @return array<string, int> number of recipes per catalogue type name */
    public function recipeCountsByType(): array;
}
