<?php

namespace Tests\Feature\Trash;

use App\Actions\Trash\PurgeTrash;
use App\Models\Character;
use App\Models\EquipmentSet;
use App\Models\ItemEvent;
use App\Models\SetItem;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurgeTrashTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ReferenceDataSeeder::class);
    }

    private function trashed(string $model, array $attributes, int $daysAgo): mixed
    {
        $row = $model::factory()->create($attributes);
        $row->delete();
        $model::withTrashed()->whereKey($row->id)->update(['deleted_at' => now()->subDays($daysAgo)->subMinutes(1)]);

        return $row;
    }

    public function test_it_purges_only_what_is_older_than_30_days(): void
    {
        $old = $this->trashed(Character::class, [], 31);
        $recent = $this->trashed(Character::class, [], 29);

        $this->artisan('trash:purge')->expectsOutputToContain('1 personnage(s)')->assertSuccessful();

        $this->assertNull(Character::withTrashed()->find($old->id));
        $this->assertNotNull(Character::withTrashed()->find($recent->id));
    }

    public function test_the_boundary_is_exactly_30_days(): void
    {
        $edgeIn = $this->trashed(EquipmentSet::class, [], 30);
        EquipmentSet::withTrashed()->whereKey($edgeIn->id)->update(['deleted_at' => now()->subDays(30)->addMinutes(5)]);
        $edgeOut = $this->trashed(EquipmentSet::class, [], 30);

        app(PurgeTrash::class)->handle();

        $this->assertNotNull(EquipmentSet::withTrashed()->find($edgeIn->id));
        $this->assertNull(EquipmentSet::withTrashed()->find($edgeOut->id));
    }

    public function test_purging_a_character_removes_its_sets_items_and_history(): void
    {
        $character = $this->trashed(Character::class, [], 40);
        $set = EquipmentSet::factory()->for($character)->create();
        $item = SetItem::factory()->for($set, 'equipmentSet')->create();
        ItemEvent::create([
            'set_item_id' => $item->id, 'type' => 'created', 'occurred_at' => now(),
        ]);

        $counts = app(PurgeTrash::class)->handle();

        $this->assertSame(1, $counts['characters']);
        $this->assertNull(EquipmentSet::withTrashed()->find($set->id));
        $this->assertNull(SetItem::withTrashed()->find($item->id));
        $this->assertSame(0, ItemEvent::count());
    }

    public function test_old_deleted_items_and_sets_are_purged_but_living_siblings_are_kept(): void
    {
        $character = Character::factory()->create();
        $set = EquipmentSet::factory()->for($character)->create();
        $keep = SetItem::factory()->for($set, 'equipmentSet')->create();
        $oldItem = SetItem::factory()->for($set, 'equipmentSet')->create(['position' => 2]);
        $oldItem->delete();
        SetItem::withTrashed()->whereKey($oldItem->id)->update(['deleted_at' => now()->subDays(45)]);

        $counts = app(PurgeTrash::class)->handle();

        $this->assertSame(1, $counts['items']);
        $this->assertNotNull(SetItem::find($keep->id));
        $this->assertNull(SetItem::withTrashed()->find($oldItem->id));
    }

    public function test_the_retention_can_be_changed_and_the_command_is_scheduled_daily(): void
    {
        $recent = $this->trashed(Character::class, [], 10);

        $this->artisan('trash:purge', ['--days' => 7])->assertSuccessful();
        $this->assertNull(Character::withTrashed()->find($recent->id));

        $events = collect(app(Schedule::class)->events())->filter(fn ($e) => str_contains($e->command, 'trash:purge'));
        $this->assertCount(1, $events);
    }
}
