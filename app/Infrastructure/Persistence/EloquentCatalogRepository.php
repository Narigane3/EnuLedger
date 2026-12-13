<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Catalog\CatalogRepository;
use App\Models\CatalogItem;
use App\Models\CatalogItemEffect;
use App\Models\CatalogSync;
use App\Models\CatalogType;
use App\Models\GameSet;
use App\Models\GameSetBonus;
use App\Models\Slot;

class EloquentCatalogRepository implements CatalogRepository
{
    public function lastSuccessfulVersion(): ?string
    {
        return CatalogSync::query()->where('status', 'success')->latest('id')->value('game_version');
    }

    public function beginSync(): CatalogSync
    {
        return CatalogSync::create(['status' => 'running', 'started_at' => now()]);
    }

    public function finishSync(CatalogSync $sync, string $status, ?string $version, int $items, int $sets, int $apiCalls, ?string $error = null): CatalogSync
    {
        $sync->update([
            'status' => $status,
            'game_version' => $version,
            'items_count' => $items,
            'sets_count' => $sets,
            'api_calls' => $apiCalls,
            'error' => $error,
            'finished_at' => now(),
        ]);

        return $sync;
    }

    public function syncTypes(array $types): array
    {
        $slots = Slot::query()->pluck('id', 'slug');
        $now = now();

        $rows = [];
        foreach ($types as $type) {
            $rows[$type['ankama_id']] = [
                'ankama_id' => $type['ankama_id'],
                'name' => $type['name'],
                'slot_id' => $type['slot_slug'] !== null ? ($slots[$type['slot_slug']] ?? null) : null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk(array_values($rows), 200) as $chunk) {
            CatalogType::query()->upsert($chunk, ['ankama_id'], ['name', 'slot_id', 'updated_at']);
        }

        return CatalogType::query()->pluck('id', 'ankama_id')->all();
    }

    public function syncSets(array $sets, string $version): array
    {
        $now = now();

        foreach (array_chunk($sets, 200) as $chunk) {
            GameSet::query()->upsert(
                array_map(fn (array $set) => [
                    'ankama_id' => $set['ankama_id'],
                    'name' => $set['name'],
                    'search_name' => $set['search_name'],
                    'level' => $set['level'],
                    'items_count' => $set['items_count'],
                    'synced_version' => $version,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $chunk),
                ['ankama_id'],
                ['name', 'search_name', 'level', 'items_count', 'synced_version', 'is_active', 'updated_at'],
            );
        }

        $ids = GameSet::query()->pluck('id', 'ankama_id')->all();

        foreach (array_chunk($sets, 100) as $chunk) {
            GameSetBonus::query()->whereIn('game_set_id', array_map(fn (array $set) => $ids[$set['ankama_id']], $chunk))->delete();

            $rows = [];
            foreach ($chunk as $set) {
                foreach ($set['bonuses'] as $bonus) {
                    $rows[] = ['game_set_id' => $ids[$set['ankama_id']], ...$bonus];
                }
            }

            foreach (array_chunk($rows, 500) as $bonusChunk) {
                GameSetBonus::query()->insert($bonusChunk);
            }
        }

        return $ids;
    }

    public function syncItems(array $items, array $typeIds, array $setIds, string $version): int
    {
        if ($items === []) {
            return 0;
        }

        $now = now();
        $slotByType = CatalogType::query()->pluck('slot_id', 'id');

        $rows = [];
        foreach ($items as $item) {
            $typeId = $item['type_ankama_id'] !== null ? ($typeIds[$item['type_ankama_id']] ?? null) : null;

            $rows[] = [
                'ankama_id' => $item['ankama_id'],
                'category' => $item['category'],
                'name' => $item['name'],
                'search_name' => $item['search_name'],
                'level' => $item['level'],
                'catalog_type_id' => $typeId,
                'slot_id' => $typeId !== null ? ($slotByType[$typeId] ?? null) : null,
                'game_set_id' => $item['set_ankama_id'] !== null ? ($setIds[$item['set_ankama_id']] ?? null) : null,
                'description' => $item['description'],
                'is_weapon' => $item['is_weapon'],
                'pods' => $item['pods'],
                'weapon' => $this->json($item['weapon']),
                'conditions' => $this->json($item['conditions']),
                'recipe' => $this->json($item['recipe']),
                'image_url' => $item['image_url'],
                'synced_version' => $version,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        // image_path is deliberately not updated: a downloaded image is kept across syncs.
        CatalogItem::query()->upsert($rows, ['category', 'ankama_id'], [
            'name', 'search_name', 'level', 'catalog_type_id', 'slot_id', 'game_set_id', 'description', 'is_weapon',
            'pods', 'weapon', 'conditions', 'recipe', 'image_url', 'synced_version', 'is_active', 'updated_at',
        ]);

        $category = $items[0]['category'];
        $ids = CatalogItem::query()
            ->where('category', $category)
            ->whereIn('ankama_id', array_column($items, 'ankama_id'))
            ->pluck('id', 'ankama_id');

        CatalogItemEffect::query()->whereIn('catalog_item_id', $ids->values()->all())->delete();

        $effects = [];
        foreach ($items as $item) {
            foreach ($item['effects'] as $effect) {
                $effects[] = ['catalog_item_id' => $ids[$item['ankama_id']], ...$effect];
            }
        }

        foreach (array_chunk($effects, 500) as $chunk) {
            CatalogItemEffect::query()->insert($chunk);
        }

        return count($items);
    }

    public function deactivateMissing(string $version): void
    {
        $unseen = fn ($query) => $query->whereNull('synced_version')->orWhere('synced_version', '!=', $version);

        CatalogItem::query()->where($unseen)->where('is_active', true)->update(['is_active' => false]);
        GameSet::query()->where($unseen)->where('is_active', true)->update(['is_active' => false]);
    }

    /** @param array<mixed>|null $value */
    private function json(?array $value): ?string
    {
        return $value === null ? null : json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
