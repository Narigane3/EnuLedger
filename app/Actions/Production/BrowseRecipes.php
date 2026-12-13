<?php

namespace App\Actions\Production;

use App\Domain\Production\ProfessionResolver;
use App\Domain\Production\RecipeCatalog;
use App\Models\CatalogItem;
use Illuminate\Pagination\LengthAwarePaginator;

class BrowseRecipes
{
    public function __construct(
        private readonly RecipeCatalog $catalog,
        private readonly ProfessionResolver $professions,
    ) {}

    /** @return LengthAwarePaginator<int, CatalogItem> */
    public function handle(?string $profession, ?string $query, ?int $levelMin, ?int $levelMax): LengthAwarePaginator
    {
        $types = [];
        $exclude = [];

        if ($profession === ProfessionResolver::OTHER) {
            $exclude = $this->professions->mappedTypes();
        } elseif ($profession !== null && $this->professions->exists($profession)) {
            $types = $this->professions->typesOf($profession);
        }

        return $this->catalog->browse($types, $exclude, $query, $levelMin, $levelMax);
    }

    /** @return list<array{key: string, name: string, recipesCount: int}> */
    public function professions(): array
    {
        $counts = $this->catalog->recipeCountsByType();
        $mapped = $this->professions->mappedTypes();
        $list = [];

        foreach ($this->professions->all() as $profession) {
            $total = $profession['key'] === ProfessionResolver::OTHER
                ? array_sum(array_diff_key($counts, array_flip($mapped)))
                : array_sum(array_intersect_key($counts, array_flip($this->professions->typesOf($profession['key']))));

            $list[] = ['key' => $profession['key'], 'name' => $profession['name'], 'recipesCount' => (int) $total];
        }

        return $list;
    }
}
