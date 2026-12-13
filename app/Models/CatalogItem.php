<?php

namespace App\Models;

use Database\Factories\CatalogItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $ankama_id
 * @property string $category equipment|resource
 * @property string $name
 * @property string $search_name
 * @property int $level
 * @property int|null $catalog_type_id
 * @property int|null $slot_id
 * @property int|null $game_set_id
 * @property string|null $description
 * @property bool $is_weapon
 * @property int|null $pods
 * @property array<string, mixed>|null $weapon
 * @property array<string, mixed>|null $conditions
 * @property list<array<string, mixed>>|null $recipe
 * @property string|null $image_url
 * @property string|null $image_path
 * @property string|null $synced_version
 * @property bool $is_active
 * @property-read CatalogType|null $type
 * @property-read Slot|null $slot
 * @property-read GameSet|null $gameSet
 */
#[Fillable(['ankama_id', 'category', 'name', 'search_name', 'level', 'catalog_type_id', 'slot_id', 'game_set_id', 'description', 'is_weapon', 'pods', 'weapon', 'conditions', 'recipe', 'image_url', 'image_path', 'synced_version', 'is_active'])]
class CatalogItem extends Model
{
    /** @use HasFactory<CatalogItemFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_weapon' => 'boolean',
            'is_active' => 'boolean',
            'weapon' => 'array',
            'conditions' => 'array',
            'recipe' => 'array',
        ];
    }

    /** @return BelongsTo<CatalogType, $this> */
    public function type(): BelongsTo
    {
        return $this->belongsTo(CatalogType::class, 'catalog_type_id');
    }

    /** @return BelongsTo<Slot, $this> */
    public function slot(): BelongsTo
    {
        return $this->belongsTo(Slot::class);
    }

    /** @return BelongsTo<GameSet, $this> */
    public function gameSet(): BelongsTo
    {
        return $this->belongsTo(GameSet::class);
    }

    /** @return HasMany<CatalogItemEffect, $this> */
    public function effects(): HasMany
    {
        return $this->hasMany(CatalogItemEffect::class)->orderBy('position');
    }
}
