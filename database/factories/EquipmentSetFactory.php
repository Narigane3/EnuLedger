<?php

namespace Database\Factories;

use App\Models\Character;
use App\Models\EquipmentSet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EquipmentSet>
 */
class EquipmentSetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'character_id' => Character::factory(),
            'name' => 'Stuff '.fake()->unique()->numberBetween(1, 9999),
            'notes' => null,
        ];
    }
}
