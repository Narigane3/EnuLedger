<?php

namespace Database\Factories;

use App\Models\Server;
use App\Models\StockLot;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockLot>
 */
class StockLotFactory extends Factory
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
            'quantity_initial' => 100,
            'quantity_remaining' => 100,
            'unit_cost' => 50,
            'source' => 'hdv',
            'acquired_at' => now(),
        ];
    }
}
