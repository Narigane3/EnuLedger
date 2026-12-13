<?php

namespace Database\Factories;

use App\Models\CatalogItem;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CatalogItem>
 */
class CatalogItemFactory extends Factory
{
    protected $model = CatalogItem::class;

    public function definition(): array
    {
        $name = fake()->unique()->lexify('Item ?????');

        return [
            'ankama_id' => fake()->unique()->numberBetween(1, 900000),
            'category' => 'equipment',
            'name' => $name,
            'search_name' => Str::of($name)->ascii()->lower()->toString(),
            'level' => fake()->numberBetween(1, 200),
            'is_weapon' => false,
            'is_active' => true,
        ];
    }
}
