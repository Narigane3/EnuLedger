<?php

namespace Tests\Feature\Stats;

use App\Actions\Sets\CreateEquipmentSet;
use App\Domain\Sets\EquipmentSetData;
use App\Domain\Sets\ItemStatus;
use App\Models\CatalogItem;
use App\Models\CatalogItemEffect;
use App\Models\Character;
use App\Models\EquipmentSet;
use App\Models\GameSet;
use App\Models\GameSetBonus;
use App\Models\SetItem;
use App\Models\Slot;
use App\Models\User;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class StatsTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ReferenceDataSeeder::class);
    }

    protected function makeSet(?User $user = null, ?Character $character = null, string $name = 'Stuff 100'): EquipmentSet
    {
        $character ??= Character::factory()->for($user ?? User::factory()->create())->create();

        return app(CreateEquipmentSet::class)->handle($character, new EquipmentSetData($name));
    }

    /**
     * Creates a catalogue item and links it to the first free line of the slot.
     *
     * @param  list<array{0: string, 1: int, 2?: int, 3?: bool}>  $effects  [stat, min, max (0 = single value), isActive]
     * @param  array<string, mixed>|null  $conditions
     */
    protected function linkItem(
        EquipmentSet $set,
        string $slot = 'hat',
        string $name = 'Coiffe de test',
        int $level = 50,
        array $effects = [],
        ItemStatus $status = ItemStatus::Equipped,
        ?array $conditions = null,
        ?GameSet $gameSet = null,
    ): SetItem {
        $slotModel = Slot::where('slug', $slot)->firstOrFail();

        $catalogItem = CatalogItem::factory()->create([
            'name' => $name,
            'level' => $level,
            'slot_id' => $slotModel->id,
            'game_set_id' => $gameSet?->id,
            'conditions' => $conditions,
        ]);

        foreach ($effects as $position => $effect) {
            $min = $effect[1];
            $max = $effect[2] ?? 0;

            CatalogItemEffect::create([
                'catalog_item_id' => $catalogItem->id,
                'position' => $position,
                'stat_ankama_id' => 1,
                'stat_name' => $effect[0],
                'int_minimum' => $min,
                'int_maximum' => $max,
                'value' => $max > $min ? $max : $min,
                'formatted' => "$min {$effect[0]}",
                'is_active' => $effect[3] ?? false,
            ]);
        }

        $line = $set->items()->where('slot_id', $slotModel->id)->whereNull('catalog_item_id')->orderBy('position')->firstOrFail();
        $line->update(['catalog_item_id' => $catalogItem->id, 'name' => $name, 'status' => $status]);

        return $line->refresh();
    }

    /** @param  array<int, array{0: string, 1: int}>  $bonuses  pieces => [stat, value] */
    protected function makeGameSet(string $name, array $bonuses): GameSet
    {
        $gameSet = GameSet::create([
            'ankama_id' => fake()->unique()->numberBetween(1, 90000),
            'name' => $name,
            'search_name' => strtolower($name),
            'level' => 20,
            'items_count' => 3,
        ]);

        foreach ($bonuses as $pieces => [$stat, $value]) {
            GameSetBonus::create([
                'game_set_id' => $gameSet->id,
                'pieces' => $pieces,
                'stat_ankama_id' => 1,
                'stat_name' => $stat,
                'int_minimum' => $value,
                'int_maximum' => 0,
                'value' => $value,
                'formatted' => "$value $stat",
            ]);
        }

        return $gameSet;
    }
}
