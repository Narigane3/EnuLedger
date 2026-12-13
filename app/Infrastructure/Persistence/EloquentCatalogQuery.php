<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Catalog\CatalogPayloadMapper;
use App\Domain\Catalog\CatalogQuery;
use App\Domain\Catalog\CatalogSearchCriteria;
use App\Models\CatalogItem;
use App\Models\CatalogItemEffect;
use App\Models\CatalogSync;
use App\Models\CatalogType;
use App\Models\GameSet;
use App\Models\Slot;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class EloquentCatalogQuery implements CatalogQuery
{
    public function search(CatalogSearchCriteria $criteria): LengthAwarePaginator
    {
        $query = CatalogItem::query()
            ->where('category', 'equipment')
            ->where('is_active', true)
            ->with(['type', 'slot', 'gameSet', 'effects']);

        $words = $criteria->words();
        foreach ($words as $word) {
            $query->whereRaw("search_name like ? escape '!'", ['%'.$this->escapeLike($word).'%']);
        }

        if ($criteria->levelMin !== null) {
            $query->where('level', '>=', $criteria->levelMin);
        }
        if ($criteria->levelMax !== null) {
            $query->where('level', '<=', $criteria->levelMax);
        }
        if ($criteria->slot !== null) {
            $query->whereIn('slot_id', Slot::query()->where('slug', $criteria->slot)->select('id'));
        }
        if ($criteria->typeId !== null) {
            $query->where('catalog_type_id', $criteria->typeId);
        }
        if ($criteria->setId !== null) {
            $query->where('game_set_id', $criteria->setId);
        }

        foreach ($criteria->stats as $filter) {
            $query->whereExists(
                CatalogItemEffect::query()
                    ->selectRaw('1')
                    ->whereColumn('catalog_item_effects.catalog_item_id', 'catalog_items.id')
                    ->where('stat_name', $filter['stat'])
                    ->where('value', '>=', $filter['min'])
                    ->toBase(),
            );
        }

        $this->applySort($query, $criteria, $words);

        return $query->paginate($criteria->perPage, ['*'], 'page', $criteria->page);
    }

    public function slotsWithItems(): array
    {
        return Slot::query()
            ->whereIn('id', CatalogItem::query()->where('category', 'equipment')->where('is_active', true)->whereNotNull('slot_id')->select('slot_id'))
            ->orderBy('sort_order')
            ->get(['slug', 'name'])
            ->map(fn (Slot $slot) => ['slug' => $slot->slug, 'name' => $slot->name])
            ->values()
            ->all();
    }

    public function typesWithItems(): array
    {
        return CatalogType::query()
            ->with('slot')
            ->whereIn('id', CatalogItem::query()->where('category', 'equipment')->where('is_active', true)->whereNotNull('catalog_type_id')->select('catalog_type_id'))
            ->orderBy('name')
            ->get()
            ->map(fn (CatalogType $type) => ['id' => $type->id, 'name' => $type->name, 'slot' => $type->slot?->slug])
            ->values()
            ->all();
    }

    public function statNames(): array
    {
        return CatalogItemEffect::query()
            ->selectRaw('stat_name, count(*) as uses')
            ->groupBy('stat_name')
            ->orderByDesc('uses')
            ->orderBy('stat_name')
            ->pluck('stat_name')
            ->map(fn ($name) => (string) $name)
            ->values()
            ->all();
    }

    public function optionsVersion(): string
    {
        return (string) (CatalogSync::query()->where('status', 'success')->max('id') ?? 0);
    }

    public function findSet(int $id): ?GameSet
    {
        return GameSet::query()->with('bonuses')->find($id);
    }

    public function searchSets(string $query, int $limit = 10): array
    {
        $words = array_filter(preg_split('/\s+/', CatalogPayloadMapper::searchName(trim($query))) ?: []);

        $sets = GameSet::query()->where('is_active', true);
        foreach ($words as $word) {
            $sets->whereRaw("search_name like ? escape '!'", ['%'.$this->escapeLike($word).'%']);
        }

        return $sets->orderBy('name')->limit($limit)->get()
            ->map(fn (GameSet $set) => ['id' => $set->id, 'name' => $set->name, 'level' => $set->level])
            ->values()
            ->all();
    }

    public function findItem(int $id): ?CatalogItem
    {
        return CatalogItem::query()
            ->with(['type', 'slot', 'effects', 'gameSet.bonuses'])
            ->find($id);
    }

    public function findByAnkamaIds(string $category, array $ankamaIds): Collection
    {
        return CatalogItem::query()
            ->where('category', $category)
            ->whereIn('ankama_id', $ankamaIds)
            ->get()
            ->keyBy('ankama_id');
    }

    public function findActiveEquipmentByName(string $name): Collection
    {
        return CatalogItem::query()
            ->where('category', 'equipment')
            ->where('is_active', true)
            ->where('search_name', CatalogPayloadMapper::searchName(trim($name)))
            ->with('slot')
            ->get();
    }

    public function findManyItems(array $ids): Collection
    {
        return CatalogItem::query()
            ->whereIn('id', $ids)
            ->where('is_active', true)
            ->with(['type', 'slot', 'gameSet', 'effects'])
            ->get()
            ->keyBy('id');
    }

    public function setPiecesBySlot(GameSet $set): Collection
    {
        return CatalogItem::query()
            ->leftJoin('slots', 'slots.id', '=', 'catalog_items.slot_id')
            ->where('catalog_items.game_set_id', $set->id)
            ->where('catalog_items.category', 'equipment')
            ->where('catalog_items.is_active', true)
            ->orderByRaw('slots.sort_order is null')
            ->orderBy('slots.sort_order')
            ->orderBy('catalog_items.level')
            ->orderBy('catalog_items.name')
            ->select('catalog_items.*')
            ->with(['type', 'slot'])
            ->get();
    }

    public function setPieces(GameSet $set): Collection
    {
        return CatalogItem::query()
            ->where('game_set_id', $set->id)
            ->where('category', 'equipment')
            ->where('is_active', true)
            ->orderBy('level')
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  Builder<CatalogItem>  $query
     * @param  list<string>  $words
     */
    private function applySort(Builder $query, CatalogSearchCriteria $criteria, array $words): void
    {
        match ($criteria->sort) {
            'level_asc' => $query->orderBy('level')->orderBy('name'),
            'level_desc' => $query->orderByDesc('level')->orderBy('name'),
            'name' => $query->orderBy('name'),
            default => $this->applyRelevance($query, $words),
        };
    }

    /**
     * Exact name first, then names starting with the query, then the rest.
     *
     * @param  Builder<CatalogItem>  $query
     * @param  list<string>  $words
     */
    private function applyRelevance(Builder $query, array $words): void
    {
        if ($words !== []) {
            $phrase = implode(' ', $words);
            $query->orderByRaw(
                "case when search_name = ? then 0 when search_name like ? escape '!' then 1 else 2 end",
                [$phrase, $this->escapeLike($phrase).'%'],
            );
        }

        $query->orderBy('name');
    }

    public function searchTradable(string $query, int $limit = 10, ?string $slot = null): Collection
    {
        $normalized = CatalogPayloadMapper::searchName(trim($query));
        $words = array_values(array_filter(preg_split('/\s+/', $normalized) ?: []));

        if ($words === []) {
            return new Collection;
        }

        $items = CatalogItem::query()->where('is_active', true);
        if ($slot !== null) {
            $items->whereIn('slot_id', Slot::query()->where('slug', $slot)->select('id'));
        }
        foreach ($words as $word) {
            $items->whereRaw("search_name like ? escape '!'", ['%'.$this->escapeLike($word).'%']);
        }

        return $items
            ->orderByRaw("case when search_name = ? then 0 when search_name like ? escape '!' then 1 else 2 end", [$normalized, $this->escapeLike($normalized).'%'])
            ->orderBy('name')
            ->limit($limit)
            ->get();
    }

    public function findTradable(int $id): ?CatalogItem
    {
        return CatalogItem::query()->where('is_active', true)->find($id);
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }
}
