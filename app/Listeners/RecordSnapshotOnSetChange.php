<?php

namespace App\Listeners;

use App\Actions\Stats\RecordSetSnapshot;
use App\Domain\Stats\Events\EquipmentSetChanged;
use App\Models\EquipmentSet;

/**
 * Synchronous listener (auto-discovered from the handle() type hint): keeps the history of a set's totals.
 */
class RecordSnapshotOnSetChange
{
    public function __construct(private readonly RecordSetSnapshot $recordSnapshot) {}

    public function handle(EquipmentSetChanged $event): void
    {
        $set = EquipmentSet::query()->find($event->setId);

        if ($set !== null) {
            $this->recordSnapshot->handle($set, $event->reason);
        }
    }
}
