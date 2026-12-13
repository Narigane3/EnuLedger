<?php

namespace App\Http\Resources;

use App\Domain\Stats\CharacteristicInput;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CharacteristicInput */
class SetCharacteristicResource extends JsonResource
{
    public static $wrap = null;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return ['stat' => $this->stat, 'source' => $this->source->value, 'value' => $this->value];
    }
}
