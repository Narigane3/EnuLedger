<?php

namespace App\Models;

use Database\Factories\CharacterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $breed_class_id
 * @property int $server_id
 * @property string $name
 * @property string|null $notes
 * @property Carbon|null $deleted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @property-read BreedClass $breedClass
 * @property-read Server $server
 */
#[Fillable(['user_id', 'breed_class_id', 'server_id', 'name', 'notes'])]
class Character extends Model
{
    /** @use HasFactory<CharacterFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<BreedClass, $this>
     */
    public function breedClass(): BelongsTo
    {
        return $this->belongsTo(BreedClass::class);
    }

    /**
     * @return BelongsTo<Server, $this>
     */
    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    /**
     * @return HasMany<EquipmentSet, $this>
     */
    public function equipmentSets(): HasMany
    {
        return $this->hasMany(EquipmentSet::class);
    }
}
