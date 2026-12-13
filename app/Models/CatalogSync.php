<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string|null $game_version
 * @property string $status running|success|failed|skipped
 * @property int $items_count
 * @property int $sets_count
 * @property int $api_calls
 * @property string|null $error
 */
#[Fillable(['game_version', 'status', 'items_count', 'sets_count', 'api_calls', 'error', 'started_at', 'finished_at'])]
class CatalogSync extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'finished_at' => 'datetime'];
    }
}
