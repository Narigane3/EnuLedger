<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $catalog_item_id
 * @property int $position
 * @property int $stat_ankama_id
 * @property string $stat_name
 * @property int $int_minimum
 * @property int $int_maximum
 * @property int $value
 * @property string $formatted
 * @property bool $is_active
 */
#[Fillable(['catalog_item_id', 'position', 'stat_ankama_id', 'stat_name', 'int_minimum', 'int_maximum', 'value', 'formatted', 'is_active'])]
class CatalogItemEffect extends Model
{
    public $timestamps = false;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
