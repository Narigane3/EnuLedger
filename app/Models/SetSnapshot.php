<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Totals of a set after a change. Append-only: never updated.
 *
 * @property int $id
 * @property int $equipment_set_id
 * @property Carbon $taken_at
 * @property array<string, int> $planned_stats
 * @property array<string, int> $actual_stats
 * @property int $required_level
 * @property int $failing
 * @property string|null $trigger
 */
#[Fillable(['equipment_set_id', 'taken_at', 'planned_stats', 'actual_stats', 'required_level', 'failing', 'trigger'])]
class SetSnapshot extends Model
{
    public const UPDATED_AT = null;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'taken_at' => 'datetime',
            'planned_stats' => 'array',
            'actual_stats' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => false);
    }
}
