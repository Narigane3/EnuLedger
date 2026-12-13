<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Sets\ItemEventData;
use App\Domain\Sets\ItemHistory;
use App\Models\ItemEvent;
use Illuminate\Support\Collection;

class EloquentItemHistory implements ItemHistory
{
    public function record(ItemEventData $event): ItemEvent
    {
        return ItemEvent::create([
            'set_item_id' => $event->setItemId,
            'user_id' => $event->userId,
            'type' => $event->type,
            'from_status' => $event->from,
            'to_status' => $event->to,
            'amount' => $event->amount,
            'meta' => $event->meta,
            'note' => $event->note,
            'occurred_at' => now(),
        ]);
    }

    public function forItem(int $setItemId): Collection
    {
        return ItemEvent::query()
            ->where('set_item_id', $setItemId)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->get();
    }
}
