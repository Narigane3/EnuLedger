<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $ankama_id
 * @property string $name
 * @property int|null $slot_id
 */
#[Fillable(['ankama_id', 'name', 'slot_id'])]
class CatalogType extends Model
{
    /** @return BelongsTo<Slot, $this> */
    public function slot(): BelongsTo
    {
        return $this->belongsTo(Slot::class);
    }
}
