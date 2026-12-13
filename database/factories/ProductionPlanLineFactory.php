<?php

namespace Database\Factories;

use App\Models\ProductionPlan;
use App\Models\ProductionPlanLine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductionPlanLine>
 */
class ProductionPlanLineFactory extends Factory
{
    public function definition(): array
    {
        return [
            'production_plan_id' => ProductionPlan::factory(),
            'ingredient_ankama_id' => fake()->unique()->numberBetween(1, 900000),
            'ingredient_subtype' => 'resources',
            'ingredient_catalog_item_id' => null,
            'name' => fake()->words(2, true),
            'quantity_per_unit' => 1,
            'price_source' => 'last',
            'supply_mode' => 'buy',
            'harvested_share' => 0,
            'manual_unit_price' => null,
            'craft_intermediate' => false,
        ];
    }
}
