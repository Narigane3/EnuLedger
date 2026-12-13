<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $ankama_id
 * @property string $name
 * @property string $search_name
 * @property int $level
 * @property int $items_count
 * @property string|null $synced_version
 * @property bool $is_active
 */
#[Fillable(['ankama_id', 'name', 'search_name', 'level', 'items_count', 'synced_version', 'is_active'])]
class GameSet extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return HasMany<GameSetBonus, $this> */
    public function bonuses(): HasMany
    {
        return $this->hasMany(GameSetBonus::class)->orderBy('pieces');
    }

    /** @return HasMany<CatalogItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(CatalogItem::class)->where('is_active', true)->orderBy('level');
    }
}
