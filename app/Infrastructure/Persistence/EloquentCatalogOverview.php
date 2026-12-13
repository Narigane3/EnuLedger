<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Admin\CatalogOverview;
use App\Models\CatalogItem;
use App\Models\CatalogItemEffect;
use App\Models\CatalogSync;
use App\Models\GameSet;

class EloquentCatalogOverview implements CatalogOverview
{
    public function recentSyncs(int $limit = 15): array
    {
        return CatalogSync::query()->latest('id')->limit($limit)->get()
            ->map(fn (CatalogSync $sync) => [
                'id' => $sync->id,
                'status' => $sync->status,
                'gameVersion' => $sync->game_version,
                'itemsCount' => $sync->items_count,
                'setsCount' => $sync->sets_count,
                'apiCalls' => $sync->api_calls,
                'error' => $sync->error,
                'startedAt' => $sync->started_at?->toIso8601String(),
                'finishedAt' => $sync->finished_at?->toIso8601String(),
            ])->all();
    }

    public function stats(): array
    {
        $last = CatalogSync::query()->where('status', 'success')->latest('id')->first();

        return [
            'items' => CatalogItem::query()->where('category', 'equipment')->where('is_active', true)->count(),
            'resources' => CatalogItem::query()->where('category', 'resource')->where('is_active', true)->count(),
            'sets' => GameSet::query()->where('is_active', true)->count(),
            'effects' => CatalogItemEffect::query()->count(),
            'lastVersion' => $last?->game_version,
            'lastSuccessAt' => $last?->finished_at?->toIso8601String(),
        ];
    }

    public function callsLastHour(): int
    {
        return (int) CatalogSync::query()->where('started_at', '>=', now()->subHour())->sum('api_calls');
    }

    public function isSyncRunning(): bool
    {
        return CatalogSync::query()
            ->where('status', 'running')
            ->where('started_at', '>=', now()->subHour())
            ->exists();
    }
}
