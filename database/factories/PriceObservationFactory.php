<?php

namespace Database\Factories;

use App\Models\PriceObservation;
use App\Models\Server;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PriceObservation>
 */
class PriceObservationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'server_id' => Server::factory(),
            'item_key' => 'n:ble',
            'item_name' => 'Blé',
            'catalog_item_id' => null,
            'lot_size' => 1,
            'lot_price' => 100,
            'unit_price' => 100,
            'source' => 'manual',
            'observed_at' => now(),
        ];
    }
}
