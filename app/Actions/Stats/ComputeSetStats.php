<?php

namespace App\Actions\Stats;

use App\Domain\Stats\Ports\SetStatsSource;
use App\Domain\Stats\SetStats;
use App\Domain\Stats\SetStatsCalculator;
use App\Domain\Stats\StatsView;
use App\Domain\Stats\ValueMode;
use App\Models\EquipmentSet;

class ComputeSetStats
{
    public function __construct(
        private readonly SetStatsSource $source,
        private readonly SetStatsCalculator $calculator,
    ) {}

    /** Overrides only change what is displayed; the saved settings of the set are untouched. */
    public function handle(EquipmentSet $set, ?StatsView $view = null, ?ValueMode $valueMode = null): SetStats
    {
        return $this->calculator->calculate($this->source->inputFor($set, $view, $valueMode));
    }
}
