<?php

namespace App\Models;

use Database\Factories\StockLotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $server_id
 * @property int|null $character_id
 * @property string $item_key
 * @property string $item_name
 * @property int|null $catalog_item_id
 * @property int $quantity_initial
 * @property int $quantity_remaining
 * @property int $unit_cost
 * @property string $source hdv|craft|harvest|other
 * @property Carbon $acquired_at
 */
#[Fillable(['user_id', 'server_id', 'character_id', 'item_key', 'item_name', 'catalog_item_id', 'quantity_initial', 'quantity_remaining', 'unit_cost', 'source', 'acquired_at'])]
class StockLot extends Model
{
    /** @use HasFactory<StockLotFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['acquired_at' => 'datetime'];
    }
}
