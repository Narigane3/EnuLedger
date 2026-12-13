<?php

namespace App\Http\Resources;

use App\Models\CatalogItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CatalogItem */
class CatalogCompareItemResource extends JsonResource
{
    public static $wrap = null;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'level' => $this->level,
            'type' => $this->type?->name,
            'slot' => $this->slot?->name,
            'imageUrl' => route('catalog.image', $this->resource, false),
            'setName' => $this->gameSet?->name,
        ];
    }
}
