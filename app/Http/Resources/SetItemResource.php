<?php

namespace App\Http\Resources;

use App\Models\SetItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SetItem */
class SetItemResource extends JsonResource
{
    public static $wrap = null;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slot' => [
                'id' => $this->slot->id,
                'name' => $this->slot->name,
                'slug' => $this->slot->slug,
                'group' => $this->slot->group,
            ],
            'position' => $this->position,
            'name' => $this->name,
            'status' => $this->status->value,
            'estimatedPrice' => $this->estimated_price,
            'priority' => $this->priority,
            'purchasePrice' => $this->purchase_price,
            'salePrice' => $this->sale_price,
            'purchasedAt' => $this->purchased_at?->toIso8601String(),
            'listedAt' => $this->listed_at?->toIso8601String(),
            'soldAt' => $this->sold_at?->toIso8601String(),
            'notes' => $this->notes,
        ];
    }
}
