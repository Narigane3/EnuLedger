<?php

namespace App\Domain\Sets;

use App\Models\ItemEvent;
use Illuminate\Support\Collection;

/** Port: append-only history of an item. There is deliberately no update or delete. */
interface ItemHistory
{
    public function record(ItemEventData $event): ItemEvent;

    /** @return Collection<int, ItemEvent> newest first */
    public function forItem(int $setItemId): Collection;
}
