<?php

namespace App\Models;

use Database\Factories\ProductionPlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $server_id
 * @property int $catalog_item_id
 * @property int $quantity
 * @property int $tool_cost
 * @property int $travel_cost
 * @property int $minutes
 * @property int|null $expected_unit_price
 * @property bool $value_harvested
 * @property string|null $notes
 * @property string $status planned|crafted
 * @property Carbon|null $crafted_at
 * @property Carbon|null $updated_at
 * @property-read Server $server
 * @property-read CatalogItem $item
 */
#[Fillable(['user_id', 'server_id', 'catalog_item_id', 'quantity', 'tool_cost', 'travel_cost', 'minutes', 'expected_unit_price', 'value_harvested', 'notes', 'status', 'crafted_at'])]
class ProductionPlan extends Model
{
    /** @use HasFactory<ProductionPlanFactory> */
    use HasFactory;

    public const PLANNED = 'planned';

    public const CRAFTED = 'crafted';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['value_harvested' => 'boolean', 'crafted_at' => 'datetime'];
    }

    /** @return BelongsTo<Server, $this> */
    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    /** @return BelongsTo<CatalogItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(CatalogItem::class, 'catalog_item_id');
    }

    /** @return HasMany<ProductionPlanLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(ProductionPlanLine::class)->orderBy('id');
    }
}
