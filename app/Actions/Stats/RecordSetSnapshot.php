<?php

namespace App\Actions\Stats;

use App\Domain\Stats\Ports\SnapshotRepository;
use App\Domain\Stats\StatsView;
use App\Models\EquipmentSet;
use App\Models\SetSnapshot;

class RecordSetSnapshot
{
    public function __construct(
        private readonly ComputeSetStats $computeStats,
        private readonly SnapshotRepository $snapshots,
    ) {}

    /**
     * Stores the planned and actual totals of the set. Skipped when nothing changed since the latest
     * snapshot, and when the set has no statistics yet and no history (no empty noise).
     */
    public function handle(EquipmentSet $set, ?string $trigger = null): ?SetSnapshot
    {
        $planned = $this->computeStats->handle($set, StatsView::Planned);
        $actual = $this->computeStats->handle($set, StatsView::Actual);

        $saved = StatsView::tryFrom($set->stats_view) === StatsView::Actual ? $actual : $planned;
        $plannedTotals = $planned->totalsByStat();
        $actualTotals = $actual->totalsByStat();
        $requiredLevel = $saved->level['required'];
        $failing = $saved->failing();

        $latest = $this->snapshots->latest($set);

        $same = $latest !== null
            && $this->normalize($latest->planned_stats) === $this->normalize($plannedTotals)
            && $this->normalize($latest->actual_stats) === $this->normalize($actualTotals)
            && $latest->required_level === $requiredLevel
            && $latest->failing === $failing;

        if ($same || ($latest === null && $plannedTotals === [] && $actualTotals === [] && $requiredLevel === 0)) {
            return null;
        }

        return $this->snapshots->add($set, $plannedTotals, $actualTotals, $requiredLevel, $failing, $trigger);
    }

    /**
     * @param  array<string, int>  $totals
     * @return array<string, int>
     */
    private function normalize(array $totals): array
    {
        ksort($totals);

        return $totals;
    }
}
