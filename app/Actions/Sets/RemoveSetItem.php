<?php

namespace App\Actions\Sets;

use App\Domain\Sets\SetItemRepository;
use App\Models\SetItem;

class RemoveSetItem
{
    public function __construct(private readonly SetItemRepository $items) {}

    /** Soft delete: the item history is kept. */
    public function handle(SetItem $item): void
    {
        $this->items->delete($item);
    }
}
