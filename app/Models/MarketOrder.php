<?php

namespace App\Models;

use Database\Factories\MarketOrderFactory;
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
 * @property int $lots
 * @property int $lot_size
 * @property int $lot_price
 * @property int $unit_cost
 * @property float $tax_rate
 * @property int $tax_paid
 * @property string $status listed|sold|withdrawn
 * @property Carbon $listed_at
 * @property Carbon|null $resolved_at
 */
#[Fillable(['user_id', 'server_id', 'character_id', 'item_key', 'item_name', 'catalog_item_id', 'lots', 'lot_size', 'lot_price', 'unit_cost', 'tax_rate', 'tax_paid', 'status', 'listed_at', 'resolved_at'])]
class MarketOrder extends Model
{
    /** @use HasFactory<MarketOrderFactory> */
    use HasFactory;

    public const LISTED = 'listed';

    public const SOLD = 'sold';

    public const WITHDRAWN = 'withdrawn';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tax_rate' => 'float',
            'listed_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }
}
