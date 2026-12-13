<?php

namespace Database\Factories;

use App\Models\EquipmentSet;
use App\Models\SetSnapshot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SetSnapshot>
 */
class SetSnapshotFactory extends Factory
{
    protected $model = SetSnapshot::class;

    public function definition(): array
    {
        return [
            'equipment_set_id' => EquipmentSet::factory(),
            'taken_at' => now(),
            'planned_stats' => [],
            'actual_stats' => [],
            'required_level' => 0,
            'failing' => 0,
            'trigger' => null,
        ];
    }
}
