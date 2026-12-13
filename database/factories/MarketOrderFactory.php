<?php

namespace Database\Factories;

use App\Models\MarketOrder;
use App\Models\Server;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MarketOrder>
 */
class MarketOrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'server_id' => Server::factory(),
            'character_id' => null,
            'item_key' => 'n:ble',
            'item_name' => 'Blé',
            'catalog_item_id' => null,
            'lots' => 1,
            'lot_size' => 10,
            'lot_price' => 1000,
            'unit_cost' => 50,
            'tax_rate' => 2,
            'tax_paid' => 20,
            'status' => MarketOrder::LISTED,
            'listed_at' => now(),
            'resolved_at' => null,
        ];
    }
}
