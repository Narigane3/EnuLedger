<?php

namespace App\Domain\Sets;

use App\Models\Slot;
use Illuminate\Support\Collection;

/** Port: read access to the equipment slot reference data. */
interface SlotRepository
{
    /** @return Collection<int, Slot> ordered by sort_order */
    public function all(): Collection;

    public function find(int $id): ?Slot;
}
