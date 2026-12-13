<?php

namespace App\Actions\Sets;

use App\Domain\Sets\ItemHistory;
use App\Models\ItemEvent;
use App\Models\SetItem;
use Illuminate\Support\Collection;

class ListItemHistory
{
    public function __construct(private readonly ItemHistory $history) {}

    /** @return Collection<int, ItemEvent> */
    public function handle(SetItem $item): Collection
    {
        return $this->history->forItem($item->id);
    }
}
