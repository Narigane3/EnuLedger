<?php

namespace App\Models;

use App\Domain\Sets\ItemEventType;
use App\Domain\Sets\ItemStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Append-only history entry. Updates and deletes are refused at model level.
 *
 * @property int $id
 * @property int $set_item_id
 * @property int|null $user_id
 * @property ItemEventType $type
 * @property ItemStatus|null $from_status
 * @property ItemStatus|null $to_status
 * @property int|null $amount
 * @property array<string, mixed>|null $meta
 * @property string|null $note
 * @property Carbon $occurred_at
 */
#[Fillable(['set_item_id', 'user_id', 'type', 'from_status', 'to_status', 'amount', 'meta', 'note', 'occurred_at'])]
class ItemEvent extends Model
{
    public const UPDATED_AT = null;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => ItemEventType::class,
            'from_status' => ItemStatus::class,
            'to_status' => ItemStatus::class,
            'meta' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => false);
        static::deleting(fn () => false);
    }
}
