<?php

namespace Tests\Feature\Stats;

use App\Actions\Sets\AddCatalogItemToSet;
use App\Actions\Sets\RemoveSetItem;
use App\Actions\Sets\TransferSetItem;
use App\Actions\Stats\RecordSetSnapshot;
use App\Domain\Sets\ItemStatus;
use App\Models\CatalogItem;
use App\Models\CatalogItemEffect;
use App\Models\Character;
use App\Models\SetSnapshot;
use App\Models\Slot;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

class SetSnapshotsTest extends StatsTestCase
{
    public function test_an_empty_set_has_no_snapshot(): void
    {
        $this->makeSet();

        $this->assertSame(0, SetSnapshot::count());
    }

    public function test_a_status_change_records_one_snapshot_with_planned_and_actual_totals(): void
    {
        $user = User::factory()->create();
        $set = $this->makeSet($user);
        $line = $this->linkItem($set, 'hat', 'Coiffe', 60, [['Vitalité', 100]], ItemStatus::ToBuy);

        $this->actingAs($user)->patch(route('items.update', $line), ['status' => 'bought'])->assertRedirect();
        $this->assertSame(1, SetSnapshot::count());

        $this->patch(route('items.update', $line), ['status' => 'equipped']);

        $snapshot = SetSnapshot::latest('id')->firstOrFail();
        $this->assertSame(2, SetSnapshot::count());
        $this->assertSame(['Vitalité' => 100], $snapshot->planned_stats);
        $this->assertSame(['Vitalité' => 100], $snapshot->actual_stats);
        $this->assertSame(60, $snapshot->required_level);
        $this->assertSame('item.updated', $snapshot->trigger);
    }

    public function test_the_actual_totals_only_count_equipped_items(): void
    {
        $user = User::factory()->create();
        $set = $this->makeSet($user);
        $line = $this->linkItem($set, 'hat', 'Coiffe', 60, [['Vitalité', 100]], ItemStatus::Bought);

        $this->actingAs($user)->patch(route('items.update', $line), ['name' => 'Coiffe renommée', 'priority' => 1]);
        app(RecordSetSnapshot::class)->handle($set->fresh(), 'test');

        $snapshot = SetSnapshot::firstOrFail();
        $this->assertSame(['Vitalité' => 100], $snapshot->planned_stats);
        $this->assertSame([], $snapshot->actual_stats);
    }

    public function test_identical_totals_do_not_create_another_snapshot(): void
    {
        $user = User::factory()->create();
        $set = $this->makeSet($user);
        $line = $this->linkItem($set, 'hat', 'Coiffe', 60, [['Vitalité', 100]], ItemStatus::Equipped);

        $recorder = app(RecordSetSnapshot::class);
        $this->assertNotNull($recorder->handle($set, 'first'));
        $this->assertNull($recorder->handle($set, 'again'));

        // A price edit changes no statistic: no new snapshot.
        $this->actingAs($user)->patch(route('items.update', $line), ['purchase_price' => 5000]);
        $this->assertSame(1, SetSnapshot::count());
    }

    public function test_settings_and_characteristics_changes_are_snapshotted(): void
    {
        $user = User::factory()->create();
        $set = $this->makeSet($user);
        $this->linkItem($set, 'hat', 'Coiffe', 60, [['Force', 10]]);
        app(RecordSetSnapshot::class)->handle($set, 'seed');

        $this->actingAs($user)->put(route('sets.characteristics.update', $set), [
            'characteristics' => [['stat' => 'Force', 'source' => 'base', 'value' => 100]],
        ]);

        $latest = SetSnapshot::latest('id')->firstOrFail();
        $this->assertSame(2, SetSnapshot::count());
        $this->assertSame(110, $latest->planned_stats['Force']);
        $this->assertSame('characteristics', $latest->trigger);
    }

    public function test_adding_a_whole_panoplie_records_a_single_snapshot(): void
    {
        $user = User::factory()->create();
        $set = $this->makeSet($user);
        $gameSet = $this->makeGameSet('Panoplie', [2 => ['Vitalité', 50]]);

        foreach (['hat', 'cloak', 'amulet'] as $slot) {
            $item = CatalogItem::factory()->create(['slot_id' => Slot::where('slug', $slot)->value('id'), 'game_set_id' => $gameSet->id, 'level' => 20]);
            CatalogItemEffect::create([
                'catalog_item_id' => $item->id, 'position' => 0, 'stat_ankama_id' => 1, 'stat_name' => 'Vitalité',
                'int_minimum' => 10, 'int_maximum' => 0, 'value' => 10, 'formatted' => '10 Vitalité',
            ]);
        }

        $this->actingAs($user)->post(route('sets.game-sets.store', $set), ['game_set_id' => $gameSet->id])->assertRedirect();

        $this->assertSame(1, SetSnapshot::count());
        $this->assertSame(['Vitalité' => 80], SetSnapshot::firstOrFail()->planned_stats);
    }

    public function test_adding_removing_and_transferring_items_record_snapshots(): void
    {
        $user = User::factory()->create();
        $character = Character::factory()->for($user)->create();
        $source = $this->makeSet($user, $character, 'Source');
        $target = $this->makeSet($user, $character, 'Cible');

        $item = CatalogItem::factory()->create(['slot_id' => Slot::where('slug', 'weapon')->value('id'), 'level' => 30]);
        CatalogItemEffect::create([
            'catalog_item_id' => $item->id, 'position' => 0, 'stat_ankama_id' => 1, 'stat_name' => 'Force',
            'int_minimum' => 20, 'int_maximum' => 0, 'value' => 20, 'formatted' => '20 Force',
        ]);

        $line = app(AddCatalogItemToSet::class)->handle($source, $item, $user);
        $this->assertSame(['Force' => 20], SetSnapshot::where('equipment_set_id', $source->id)->latest('id')->firstOrFail()->planned_stats);

        $line->update(['status' => ItemStatus::Bought]);
        app(TransferSetItem::class)->handle($line->fresh(), $target, $user);

        $this->assertSame([], SetSnapshot::where('equipment_set_id', $source->id)->latest('id')->firstOrFail()->planned_stats);
        $this->assertSame(['Force' => 20], SetSnapshot::where('equipment_set_id', $target->id)->latest('id')->firstOrFail()->planned_stats);

        app(RemoveSetItem::class)->handle($line->fresh());
        $this->assertSame([], SetSnapshot::where('equipment_set_id', $target->id)->latest('id')->firstOrFail()->planned_stats);
    }

    public function test_snapshots_are_listed_newest_first_for_the_displayed_view(): void
    {
        $user = User::factory()->create();
        $set = $this->makeSet($user);
        $line = $this->linkItem($set, 'hat', 'Coiffe', 60, [['Vitalité', 100]], ItemStatus::Bought);
        $this->actingAs($user)->patch(route('items.update', $line), ['status' => 'equipped']);
        $this->patch(route('items.update', $line), ['status' => 'bought']);

        $this->get(route('sets.stats.show', $set))->assertInertia(fn (Assert $page) => $page
            ->has('snapshots', 2)
            ->where('snapshots.0.stats', ['Vitalité' => 100])
            ->where('snapshots.0.requiredLevel', 60)
            ->where('snapshots.0.failing', 0)
            ->has('snapshots.0.takenAt'));

        $this->get(route('sets.stats.show', [$set, 'view' => 'actual']))->assertInertia(fn (Assert $page) => $page
            ->where('snapshots.0.stats', [])
            ->where('snapshots.1.stats', ['Vitalité' => 100]));
    }

    public function test_only_the_latest_twenty_snapshots_are_listed(): void
    {
        $user = User::factory()->create();
        $set = $this->makeSet($user);

        foreach (range(1, 25) as $i) {
            SetSnapshot::create([
                'equipment_set_id' => $set->id, 'taken_at' => now()->addMinutes($i),
                'planned_stats' => ['Force' => $i], 'actual_stats' => [], 'required_level' => $i, 'failing' => 0,
            ]);
        }

        $this->actingAs($user)->get(route('sets.stats.show', $set))->assertInertia(fn (Assert $page) => $page
            ->has('snapshots', 20)
            ->where('snapshots.0.requiredLevel', 25));
    }

    public function test_a_snapshot_cannot_be_modified(): void
    {
        $set = $this->makeSet();
        $snapshot = SetSnapshot::create([
            'equipment_set_id' => $set->id, 'taken_at' => now(), 'planned_stats' => [], 'actual_stats' => [], 'required_level' => 1, 'failing' => 0,
        ]);

        $snapshot->update(['required_level' => 99]);

        $this->assertSame(1, $snapshot->fresh()->required_level);
    }
}
