<?php

namespace Database\Factories;

use App\Models\Server;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Server>
 */
class ServerFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->lexify('Serveur ????');

        return ['name' => $name, 'slug' => str($name)->slug()->toString()];
    }
}
