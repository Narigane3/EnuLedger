<?php

namespace App\Http\Resources;

use App\Models\EquipmentSet;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin EquipmentSet */
class EquipmentSetResource extends JsonResource
{
    public static $wrap = null;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'characterId' => $this->character_id,
            'name' => $this->name,
            'notes' => $this->notes,
            'targetLevel' => $this->target_level,
            'levelMode' => $this->level_mode,
            'manualLevel' => $this->manual_level,
            'statsView' => $this->stats_view,
            'valueMode' => $this->value_mode,
        ];
    }
}
