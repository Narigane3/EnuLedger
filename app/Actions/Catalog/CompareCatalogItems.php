<?php

namespace App\Actions\Catalog;

use App\Domain\Catalog\CatalogQuery;
use App\Domain\Catalog\ItemComparison;
use App\Models\CatalogItem;
use App\Models\CatalogItemEffect;
use Illuminate\Support\Collection;

class CompareCatalogItems
{
    public function __construct(private readonly CatalogQuery $catalog) {}

    /**
     * @param  array<int, int>  $ids  in display order
     * @return array{items: Collection<int, CatalogItem>, rows: array<int, array<string, mixed>>, weapon: array<int, array<string, mixed>>}|null
     *                                                                                                                                           null when fewer than 2 or more than 4 distinct valid items
     */
    public function handle(array $ids): ?array
    {
        $ids = array_values(array_unique($ids));

        if (count($ids) > ItemComparison::MAX_ITEMS) {
            return null;
        }

        $found = $this->catalog->findManyItems($ids);
        $items = collect($ids)->map(fn (int $id) => $found->get($id))->filter()->values();

        if ($items->count() < ItemComparison::MIN_ITEMS) {
            return null;
        }

        return [
            'items' => $items,
            'rows' => ItemComparison::rows($items->map(
                fn (CatalogItem $item) => $item->effects->map(fn (CatalogItemEffect $effect) => [
                    'stat' => $effect->stat_name,
                    'formatted' => $effect->formatted,
                    'value' => $effect->value,
                ])->values()->all(),
            )->all()),
            'weapon' => ItemComparison::weaponRows($items->map(fn (CatalogItem $item) => $item->weapon)->all()),
        ];
    }
}
