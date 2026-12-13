<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Sets\SlotRepository;
use App\Models\Slot;
use Illuminate\Support\Collection;

class EloquentSlotRepository implements SlotRepository
{
    public function all(): Collection
    {
        return Slot::query()->orderBy('sort_order')->get();
    }

    public function find(int $id): ?Slot
    {
        return Slot::query()->find($id);
    }
}
