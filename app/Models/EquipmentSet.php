<?php

namespace App\Models;

use Database\Factories\EquipmentSetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $character_id
 * @property string $name
 * @property string|null $notes
 * @property Carbon|null $deleted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Character $character
 */
#[Fillable(['character_id', 'name', 'notes'])]
class EquipmentSet extends Model
{
    /** @use HasFactory<EquipmentSetFactory> */
    use HasFactory, SoftDeletes;

    /** @return BelongsTo<Character, $this> */
    public function character(): BelongsTo
    {
        return $this->belongsTo(Character::class);
    }

    /** @return HasMany<SetItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(SetItem::class);
    }
}
