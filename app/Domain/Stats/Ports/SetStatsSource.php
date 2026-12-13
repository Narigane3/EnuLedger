<?php

namespace App\Domain\Stats\Ports;

use App\Domain\Stats\StatsInput;
use App\Domain\Stats\StatsView;
use App\Domain\Stats\ValueMode;
use App\Models\EquipmentSet;

/** Port: builds the calculator input of a set (constant number of queries, whatever the number of lines). */
interface SetStatsSource
{
    /** $view and $valueMode override the set's saved settings (display only, nothing is saved). */
    public function inputFor(EquipmentSet $set, ?StatsView $view = null, ?ValueMode $valueMode = null): StatsInput;
}
