<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Stats\Ports\SnapshotRepository;
use App\Models\EquipmentSet;
use App\Models\SetSnapshot;
use Illuminate\Support\Collection;

class EloquentSnapshotRepository implements SnapshotRepository
{
    public function latest(EquipmentSet $set): ?SetSnapshot
    {
        return SetSnapshot::query()->where('equipment_set_id', $set->id)->orderByDesc('id')->first();
    }

    public function add(EquipmentSet $set, array $planned, array $actual, int $requiredLevel, int $failing, ?string $trigger): SetSnapshot
    {
        return SetSnapshot::create([
            'equipment_set_id' => $set->id,
            'taken_at' => now(),
            'planned_stats' => $planned,
            'actual_stats' => $actual,
            'required_level' => $requiredLevel,
            'failing' => $failing,
            'trigger' => $trigger,
        ]);
    }

    public function recent(EquipmentSet $set, int $limit): Collection
    {
        return SetSnapshot::query()
            ->where('equipment_set_id', $set->id)
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }
}
