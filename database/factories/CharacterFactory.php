<?php

namespace Database\Factories;

use App\Models\BreedClass;
use App\Models\Character;
use App\Models\Server;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Character>
 */
class CharacterFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'breed_class_id' => BreedClass::factory(),
            'server_id' => Server::factory(),
            'name' => fake()->unique()->firstName(),
            'notes' => null,
        ];
    }
}
