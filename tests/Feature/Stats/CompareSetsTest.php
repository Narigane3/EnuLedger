<?php

namespace Tests\Feature\Stats;

use App\Domain\Sets\ItemStatus;
use App\Models\Character;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

class CompareSetsTest extends StatsTestCase
{
    public function test_guests_are_redirected(): void
    {
        $this->get(route('sets.compare', ['ids' => [1, 2]]))->assertRedirect(route('login'));
    }

    public function test_two_sets_are_compared_with_rows_and_best_values(): void
    {
        $user = User::factory()->create();
        $character = Character::factory()->for($user)->create(['name' => 'Iopix']);
        $a = $this->makeSet($user, $character, 'Stuff A');
        $b = $this->makeSet($user, $character, 'Stuff B');
        $this->linkItem($a, 'hat', 'Coiffe A', 60, [['Force', 50], ['Vitalité', 200]]);
        $this->linkItem($b, 'hat', 'Coiffe B', 90, [['Force', 80], ['Vitalité', 200], ['PA', 1]]);

        $this->actingAs($user)->get(route('sets.compare', ['ids' => [$a->id, $b->id]]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('sets/compare')
                ->where('view', 'planned')
                ->has('sets', 2)
                ->where('sets.0.id', $a->id)
                ->where('sets.0.name', 'Stuff A')
                ->where('sets.0.characterName', 'Iopix')
                ->has('sets.0.serverName')
                ->where('sets.0.requiredLevel', 60)
                ->where('sets.1.requiredLevel', 90)
                ->where('sets.0.failing', 0)
                ->has('sets.0.netCost')
                ->has('sets.0.panoplies')
                ->where('rows', function ($rows) {
                    $by = collect($rows)->keyBy('stat');

                    return $by['Force']['values'] === [50, 80] && $by['Force']['bestIndexes'] === [1]
                        && $by['Vitalité']['values'] === [200, 200] && $by['Vitalité']['bestIndexes'] === []
                        && $by['PA']['values'] === [0, 1] && $by['PA']['bestIndexes'] === [1]
                        && $by['Force']['group'] === 'characteristics';
                }));
    }

    public function test_the_order_of_the_ids_is_kept_and_the_view_is_applied(): void
    {
        $user = User::factory()->create();
        $a = $this->makeSet($user, null, 'A');
        $b = $this->makeSet($user, null, 'B');
        $this->linkItem($a, 'hat', 'Coiffe A', 10, [['Force', 10]], ItemStatus::ToBuy);
        $this->linkItem($b, 'hat', 'Coiffe B', 10, [['Force', 5]], ItemStatus::Equipped);

        $this->actingAs($user)->get(route('sets.compare', ['ids' => [$b->id, $a->id], 'view' => 'actual']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('view', 'actual')
                ->where('sets.0.id', $b->id)
                ->where('rows', fn ($rows) => collect($rows)->firstWhere('stat', 'Force')['values'] === [5, 0]));
    }

    public function test_ties_have_no_best_index_and_the_best_can_be_shared(): void
    {
        $user = User::factory()->create();
        [$a, $b, $c] = [$this->makeSet($user, null, 'A'), $this->makeSet($user, null, 'B'), $this->makeSet($user, null, 'C')];
        $this->linkItem($a, 'hat', 'A', 10, [['Force', 30], ['Chance', 5]]);
        $this->linkItem($b, 'hat', 'B', 10, [['Force', 30], ['Chance', 5]]);
        $this->linkItem($c, 'hat', 'C', 10, [['Force', 10], ['Chance', 5]]);

        $this->actingAs($user)->get(route('sets.compare', ['ids' => [$a->id, $b->id, $c->id]]))
            ->assertInertia(fn (Assert $page) => $page->where('rows', function ($rows) {
                $by = collect($rows)->keyBy('stat');

                return $by['Force']['bestIndexes'] === [0, 1] && $by['Chance']['bestIndexes'] === [];
            }));
    }

    public function test_rows_are_ordered_by_group_then_name(): void
    {
        $user = User::factory()->create();
        $a = $this->makeSet($user, null, 'A');
        $b = $this->makeSet($user, null, 'B');
        $this->linkItem($a, 'hat', 'A', 10, [['% Résistance Feu', 5], ['Dommage Feu', 3], ['PA', 1], ['Vitalité', 100], ['Force', 10]]);
        $this->linkItem($b, 'hat', 'B', 10, [['Agilité', 5]]);

        $this->actingAs($user)->get(route('sets.compare', ['ids' => [$a->id, $b->id]]))
            ->assertInertia(fn (Assert $page) => $page->where('rows', function ($rows) {
                $groups = collect($rows)->pluck('group')->unique()->values()->all();
                $order = ['characteristics', 'combat', 'damage', 'resistance'];

                return $groups === array_values(array_intersect($order, $groups))
                    && collect($rows)->where('group', 'characteristics')->pluck('stat')->all() === ['Agilité', 'Force', 'Vitalité'];
            }));
    }

    public function test_the_net_cost_comes_from_the_ledger(): void
    {
        $user = User::factory()->create();
        $a = $this->makeSet($user, null, 'A');
        $b = $this->makeSet($user, null, 'B');
        $line = $this->linkItem($a, 'hat', 'Coiffe', 10, [['Force', 10]]);
        $line->update(['purchase_price' => 120000]);

        $this->actingAs($user)->get(route('sets.compare', ['ids' => [$a->id, $b->id]]))
            ->assertInertia(fn (Assert $page) => $page->where('sets.0.netCost', 120000)->where('sets.1.netCost', 0));
    }

    public function test_panoplies_are_summarised_per_set(): void
    {
        $user = User::factory()->create();
        $a = $this->makeSet($user, null, 'A');
        $b = $this->makeSet($user, null, 'B');
        $gameSet = $this->makeGameSet('Panoplie du test', [2 => ['Vitalité', 50]]);
        $this->linkItem($a, 'hat', 'P1', 10, [], gameSet: $gameSet);
        $this->linkItem($a, 'cloak', 'P2', 10, [], gameSet: $gameSet);

        $this->actingAs($user)->get(route('sets.compare', ['ids' => [$a->id, $b->id]]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('sets.0.panoplies', [['name' => 'Panoplie du test', 'owned' => 2, 'total' => 3, 'activeTier' => 2]])
                ->where('sets.1.panoplies', []));
    }

    public function test_other_users_sets_are_ignored_and_the_count_rule_applies(): void
    {
        $user = User::factory()->create();
        $mine = $this->makeSet($user, null, 'Mine');
        $theirs = $this->makeSet(null, null, 'Theirs');
        $mine2 = $this->makeSet($user, null, 'Mine 2');

        $this->actingAs($user)->get(route('sets.compare', ['ids' => [$mine->id, $theirs->id]]))
            ->assertRedirect(route('characters.index'));

        $this->get(route('sets.compare', ['ids' => [$mine->id, $theirs->id, $mine2->id]]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('sets', 2)->where('sets.1.id', $mine2->id));
    }

    public function test_fewer_than_two_or_more_than_four_sets_redirect_with_an_error(): void
    {
        $user = User::factory()->create();
        $sets = collect(range(1, 5))->map(fn ($i) => $this->makeSet($user, null, "Set $i"));

        $this->actingAs($user)->get(route('sets.compare'))->assertRedirect(route('characters.index'));
        $this->get(route('sets.compare', ['ids' => [$sets[0]->id]]))->assertRedirect(route('characters.index'));
        $this->get(route('sets.compare', ['ids' => [$sets[0]->id, $sets[0]->id]]))->assertRedirect(route('characters.index'));
        $this->get(route('sets.compare', ['ids' => $sets->pluck('id')->all()]))->assertRedirect(route('characters.index'));
        $this->get(route('sets.compare', ['ids' => $sets->take(4)->pluck('id')->all()]))->assertOk();
    }

    public function test_deleted_sets_are_ignored(): void
    {
        $user = User::factory()->create();
        $a = $this->makeSet($user, null, 'A');
        $b = $this->makeSet($user, null, 'B');
        $b->delete();

        $this->actingAs($user)->get(route('sets.compare', ['ids' => [$a->id, $b->id]]))->assertRedirect(route('characters.index'));
    }
}
