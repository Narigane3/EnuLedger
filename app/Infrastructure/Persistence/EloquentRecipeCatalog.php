<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Production\RecipeCatalog;
use App\Models\CatalogItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EloquentRecipeCatalog implements RecipeCatalog
{
    /** Recipe ingredient subtype -> catalogue category. Consumables are not in the catalogue. */
    private const CATEGORIES = ['resources' => 'resource', 'equipment' => 'equipment'];

    public function findItem(int $id): ?CatalogItem
    {
        return CatalogItem::query()->with('type')->find($id);
    }

    public function itemsWithRecipe(array $ids): Collection
    {
        if ($ids === []) {
            return new Collection;
        }

        return CatalogItem::query()
            ->with('type')
            ->whereIn('id', $ids)
            ->where('category', 'equipment')
            ->where('is_active', true)
            ->whereNotNull('recipe')
            ->get();
    }

    public function ingredients(array $refs): array
    {
        $bySubtype = [];
        foreach ($refs as $ref) {
            $subtype = (string) ($ref['item_subtype'] ?? '');
            if (isset(self::CATEGORIES[$subtype])) {
                $bySubtype[$subtype][] = (int) $ref['item_ankama_id'];
            }
        }

        $found = [];
        foreach ($bySubtype as $subtype => $ids) {
            CatalogItem::query()
                ->where('category', self::CATEGORIES[$subtype])
                ->whereIn('ankama_id', array_values(array_unique($ids)))
                ->get()
                ->each(function (CatalogItem $item) use (&$found, $subtype) {
                    $found[$subtype.':'.$item->ankama_id] = $item;
                });
        }

        return $found;
    }

    public function browse(array $typeNames, array $excludeTypeNames, ?string $query, ?int $levelMin, ?int $levelMax, int $perPage = 24): LengthAwarePaginator
    {
        $builder = CatalogItem::query()
            ->where('category', 'equipment')
            ->where('is_active', true)
            ->whereNotNull('recipe')
            ->with('type');

        if ($typeNames !== []) {
            $builder->whereHas('type', fn (Builder $q) => $q->whereIn('name', $typeNames));
        }

        if ($excludeTypeNames !== []) {
            $builder->where(fn (Builder $q) => $q
                ->whereDoesntHave('type')
                ->orWhereHas('type', fn (Builder $t) => $t->whereNotIn('name', $excludeTypeNames)));
        }

        foreach (preg_split('/\s+/', Str::of((string) $query)->ascii()->lower()->trim()->toString(), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $builder->where('search_name', 'like', '%'.addcslashes($word, '%_\\').'%');
        }

        if ($levelMin !== null) {
            $builder->where('level', '>=', $levelMin);
        }

        if ($levelMax !== null) {
            $builder->where('level', '<=', $levelMax);
        }

        return $builder->orderBy('level')->orderBy('name')->paginate($perPage);
    }

    public function recipeCountsByType(): array
    {
        return DB::table('catalog_items')
            ->join('catalog_types', 'catalog_types.id', '=', 'catalog_items.catalog_type_id')
            ->where('catalog_items.category', 'equipment')
            ->where('catalog_items.is_active', true)
            ->whereNotNull('catalog_items.recipe')
            ->groupBy('catalog_types.name')
            ->selectRaw('catalog_types.name as name, count(*) as total')
            ->pluck('total', 'name')
            ->map(fn ($total) => (int) $total)
            ->all();
    }
}
