<?php

namespace App\Http\Resources;

use App\Domain\Catalog\CatalogItemDetails;
use App\Models\CatalogItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CatalogItemDetails */
class CatalogItemDetailsResource extends JsonResource
{
    public static $wrap = null;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $item = $this->item;
        $set = $item->gameSet;

        return [
            'id' => $item->id,
            'name' => $item->name,
            'level' => $item->level,
            'category' => $item->category,
            'description' => $item->description,
            'type' => $item->type?->name,
            'slot' => $item->slot?->name,
            'imageUrl' => route('catalog.image', $item, false),
            'pods' => $item->pods,
            'effects' => $item->effects->map(fn ($effect) => [
                'stat' => $effect->stat_name,
                'formatted' => $effect->formatted,
                'min' => $effect->int_minimum,
                'max' => $effect->int_maximum,
            ])->values()->all(),
            'weapon' => $this->weapon($item),
            'conditionsText' => $this->conditionsText,
            'recipe' => $this->recipe,
            'set' => $set === null ? null : [
                'id' => $set->id,
                'name' => $set->name,
                'level' => $set->level,
                'itemsCount' => $set->items_count,
                'bonuses' => $this->setBonuses,
                'pieces' => $this->setPieces->map(fn (CatalogItem $piece) => [
                    'id' => $piece->id,
                    'name' => $piece->name,
                    'level' => $piece->level,
                    'imageUrl' => route('catalog.image', $piece, false),
                ])->values()->all(),
            ],
        ];
    }

    /** @return array<string, mixed>|null */
    private function weapon(CatalogItem $item): ?array
    {
        $weapon = $item->weapon;

        if ($weapon === null) {
            return null;
        }

        return [
            'apCost' => $weapon['ap_cost'] ?? null,
            'range' => isset($weapon['range']) ? ['min' => $weapon['range']['min'] ?? null, 'max' => $weapon['range']['max'] ?? null] : null,
            'criticalHitProbability' => $weapon['critical_hit_probability'] ?? null,
            'criticalHitBonus' => $weapon['critical_hit_bonus'] ?? null,
            'maxCastPerTurn' => $weapon['max_cast_per_turn'] ?? null,
            'isWeapon' => $item->is_weapon,
        ];
    }
}
