<?php

namespace App\Actions\Trading;

use App\Domain\Catalog\CatalogQuery;
use App\Models\CatalogItem;
use Illuminate\Support\Collection;

class SearchTradableItems
{
    public function __construct(private readonly CatalogQuery $catalog) {}

    /** @return Collection<int, CatalogItem> */
    public function handle(string $query): Collection
    {
        return $this->catalog->searchTradable($query, 10);
    }
}
