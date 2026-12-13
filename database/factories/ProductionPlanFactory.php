<?php

namespace Database\Factories;

use App\Models\ProductionPlan;
use App\Models\Server;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductionPlan>
 */
class ProductionPlanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'server_id' => Server::factory(),
            'catalog_item_id' => CatalogItemFactory::new(),
            'quantity' => 1,
            'tool_cost' => 0,
            'travel_cost' => 0,
            'minutes' => 0,
            'value_harvested' => false,
            'status' => ProductionPlan::PLANNED,
        ];
    }
}
