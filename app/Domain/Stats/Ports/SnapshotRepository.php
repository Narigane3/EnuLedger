<?php

namespace App\Domain\Stats\Ports;

use App\Models\EquipmentSet;
use App\Models\SetSnapshot;
use Illuminate\Support\Collection;

/** Port: append-only history of the totals of a set. */
interface SnapshotRepository
{
    public function latest(EquipmentSet $set): ?SetSnapshot;

    /**
     * @param  array<string, int>  $planned
     * @param  array<string, int>  $actual
     */
    public function add(EquipmentSet $set, array $planned, array $actual, int $requiredLevel, int $failing, ?string $trigger): SetSnapshot;

    /** @return Collection<int, SetSnapshot> newest first */
    public function recent(EquipmentSet $set, int $limit): Collection;
}
