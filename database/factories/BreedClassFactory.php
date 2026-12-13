<?php

namespace Database\Factories;

use App\Models\BreedClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BreedClass>
 */
class BreedClassFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->lexify('Classe ????');

        return ['name' => $name, 'slug' => str($name)->slug()->toString()];
    }
}
