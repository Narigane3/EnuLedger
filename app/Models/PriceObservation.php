<?php

namespace App\Models;

use Database\Factories\PriceObservationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $server_id
 * @property string $item_key
 * @property string $item_name
 * @property int|null $catalog_item_id
 * @property int $lot_size
 * @property int $lot_price
 * @property int $unit_price
 * @property string $source manual|purchase|listing
 * @property Carbon $observed_at
 */
#[Fillable(['user_id', 'server_id', 'item_key', 'item_name', 'catalog_item_id', 'lot_size', 'lot_price', 'unit_price', 'source', 'observed_at'])]
class PriceObservation extends Model
{
    /** @use HasFactory<PriceObservationFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['observed_at' => 'datetime'];
    }
}
