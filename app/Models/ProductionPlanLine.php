<?php

namespace App\Models;

use Database\Factories\ProductionPlanLineFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $production_plan_id
 * @property int $ingredient_ankama_id
 * @property string $ingredient_subtype
 * @property int|null $ingredient_catalog_item_id
 * @property string $name
 * @property int $quantity_per_unit
 * @property string $price_source
 * @property string $supply_mode
 * @property int $harvested_share
 * @property int|null $manual_unit_price
 * @property bool $craft_intermediate
 * @property-read ProductionPlan $plan
 * @property-read CatalogItem|null $ingredient
 */
#[Fillable(['production_plan_id', 'ingredient_ankama_id', 'ingredient_subtype', 'ingredient_catalog_item_id', 'name', 'quantity_per_unit', 'price_source', 'supply_mode', 'harvested_share', 'manual_unit_price', 'craft_intermediate'])]
class ProductionPlanLine extends Model
{
    /** @use HasFactory<ProductionPlanLineFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['craft_intermediate' => 'boolean'];
    }

    /** @return BelongsTo<ProductionPlan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(ProductionPlan::class, 'production_plan_id');
    }

    /** @return BelongsTo<CatalogItem, $this> */
    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(CatalogItem::class, 'ingredient_catalog_item_id');
    }
}
