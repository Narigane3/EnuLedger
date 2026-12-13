<?php

namespace App\Actions\Catalog;

use App\Domain\Catalog\CatalogQuery;
use App\Domain\Catalog\CatalogSearchCriteria;
use App\Models\CatalogItem;
use Illuminate\Pagination\LengthAwarePaginator;

class SearchCatalogItems
{
    public function __construct(private readonly CatalogQuery $catalog) {}

    /** @return LengthAwarePaginator<int, CatalogItem> */
    public function handle(CatalogSearchCriteria $criteria): LengthAwarePaginator
    {
        return $this->catalog->search($criteria);
    }
}
