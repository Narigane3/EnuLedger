<?php

namespace App\Models;

use App\Domain\Sets\ItemStatus;
use Database\Factories\SetItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $equipment_set_id
 * @property int $slot_id
 * @property int|null $catalog_item_id
 * @property int $position
 * @property string|null $name
 * @property ItemStatus $status
 * @property int|null $estimated_price
 * @property int|null $priority
 * @property int|null $purchase_price
 * @property int|null $sale_price
 * @property float|null $tax_rate
 * @property int $tax_paid
 * @property Carbon|null $purchased_at
 * @property Carbon|null $listed_at
 * @property Carbon|null $sold_at
 * @property string|null $notes
 * @property-read EquipmentSet $equipmentSet
 * @property-read Slot $slot
 * @property-read CatalogItem|null $catalogItem
 */
#[Fillable([
    'equipment_set_id', 'slot_id', 'catalog_item_id', 'position', 'name', 'status', 'estimated_price', 'priority',
    'purchase_price', 'sale_price', 'tax_rate', 'tax_paid', 'purchased_at', 'listed_at', 'sold_at', 'notes',
])]
class SetItem extends Model
{
    /** @use HasFactory<SetItemFactory> */
    use HasFactory, SoftDeletes;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => ItemStatus::class,
            'tax_rate' => 'float',
            'tax_paid' => 'integer',
            'purchased_at' => 'datetime',
            'listed_at' => 'datetime',
            'sold_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<EquipmentSet, $this> */
    public function equipmentSet(): BelongsTo
    {
        return $this->belongsTo(EquipmentSet::class);
    }

    /** @return BelongsTo<Slot, $this> */
    public function slot(): BelongsTo
    {
        return $this->belongsTo(Slot::class);
    }

    /** @return BelongsTo<CatalogItem, $this> */
    public function catalogItem(): BelongsTo
    {
        return $this->belongsTo(CatalogItem::class);
    }

    /** @return HasMany<ItemEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(ItemEvent::class);
    }
}
