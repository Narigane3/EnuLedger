<?php

namespace App\Actions\Stats;

use App\Domain\Stats\Ports\SnapshotRepository;
use App\Domain\Stats\StatsView;
use App\Models\EquipmentSet;
use App\Models\SetSnapshot;

class ListSetSnapshots
{
    public const LIMIT = 20;

    public function __construct(private readonly SnapshotRepository $snapshots) {}

    /**
     * Latest snapshots, newest first, with the totals of the requested view.
     *
     * @return list<array{id: int, takenAt: string, requiredLevel: int, failing: int, stats: array<string, int>}>
     */
    public function handle(EquipmentSet $set, StatsView $view): array
    {
        return array_values($this->snapshots->recent($set, self::LIMIT)
            ->map(fn (SetSnapshot $s) => [
                'id' => $s->id,
                'takenAt' => $s->taken_at->toIso8601String(),
                'requiredLevel' => $s->required_level,
                'failing' => $s->failing,
                'stats' => $view === StatsView::Actual ? $s->actual_stats : $s->planned_stats,
            ])
            ->all());
    }
}
