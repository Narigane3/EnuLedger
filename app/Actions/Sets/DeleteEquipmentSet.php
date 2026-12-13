<?php

namespace App\Actions\Sets;

use App\Domain\Sets\EquipmentSetRepository;
use App\Models\EquipmentSet;

class DeleteEquipmentSet
{
    public function __construct(private readonly EquipmentSetRepository $sets) {}

    /** Soft delete: the set can be restored within the retention period. */
    public function handle(EquipmentSet $set): void
    {
        $this->sets->delete($set);
    }
}
