<?php

namespace App\Http\Resources;

use App\Models\ItemEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ItemEvent */
class ItemEventResource extends JsonResource
{
    public static $wrap = null;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'from' => $this->from_status?->value,
            'to' => $this->to_status?->value,
            'amount' => $this->amount,
            'meta' => $this->meta,
            'note' => $this->note,
            'occurredAt' => $this->occurred_at->toIso8601String(),
        ];
    }
}
