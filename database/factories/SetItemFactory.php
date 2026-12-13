<?php

namespace Database\Factories;

use App\Domain\Sets\ItemStatus;
use App\Models\EquipmentSet;
use App\Models\SetItem;
use App\Models\Slot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SetItem>
 */
class SetItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'equipment_set_id' => EquipmentSet::factory(),
            'slot_id' => fn () => Slot::query()->firstOrCreate(
                ['slug' => 'hat'],
                ['name' => 'Chapeau', 'group' => 'equipment', 'max_per_set' => 1, 'sort_order' => 0],
            )->id,
            'position' => 1,
            'name' => fake()->words(2, true),
            'status' => ItemStatus::ToBuy,
        ];
    }
}
