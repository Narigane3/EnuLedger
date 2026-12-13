<?php

namespace App\Actions\Catalog;

use App\Domain\Catalog\CatalogQuery;
use App\Domain\Catalog\CatalogSearchCriteria;
use App\Models\GameSet;
use Illuminate\Support\Facades\Cache;

class GetCatalogFilterOptions
{
    private const TTL_SECONDS = 3600;

    public function __construct(private readonly CatalogQuery $catalog) {}

    /**
     * Options of the filter form. Cached for an hour, keyed by the last successful sync so a new
     * catalogue version is picked up immediately.
     *
     * @return array{slots: array<int, array{slug: string, name: string}>, types: array<int, array{id: int, name: string, slot: string|null}>, stats: array<int, string>, sorts: array<int, array{value: string, label: string}>}
     */
    public function handle(): array
    {
        return Cache::remember(
            'catalog.options.'.$this->catalog->optionsVersion(),
            self::TTL_SECONDS,
            fn () => [
                'slots' => $this->catalog->slotsWithItems(),
                'types' => $this->catalog->typesWithItems(),
                'stats' => $this->catalog->statNames(),
                'sorts' => [
                    ['value' => 'relevance', 'label' => 'Pertinence'],
                    ['value' => 'name', 'label' => 'Nom (A-Z)'],
                    ['value' => 'level_asc', 'label' => 'Niveau croissant'],
                    ['value' => 'level_desc', 'label' => 'Niveau décroissant'],
                ],
            ],
        );
    }

    public function selectedSet(CatalogSearchCriteria $criteria): ?GameSet
    {
        return $criteria->setId === null ? null : $this->catalog->findSet($criteria->setId);
    }

    /**
     * Name autocomplete for the set filter (10 results at most).
     *
     * @return array<int, array{id: int, name: string, level: int}>
     */
    public function sets(string $query): array
    {
        return $this->catalog->searchSets($query, 10);
    }
}
