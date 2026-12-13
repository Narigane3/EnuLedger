<?php

namespace Tests\Feature\Purchases;

use App\Actions\Sets\CreateEquipmentSet;
use App\Domain\Sets\EquipmentSetData;
use App\Domain\Sets\ItemStatus;
use App\Models\Character;
use App\Models\EquipmentSet;
use App\Models\SetItem;
use App\Models\Slot;
use App\Models\User;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PurchasePlanPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ReferenceDataSeeder::class);
    }

    private function makeSet(User $user, string $name = 'Stuff 80', ?Character $character = null): EquipmentSet
    {
        $character ??= Character::factory()->for($user)->create();

        return app(CreateEquipmentSet::class)->handle($character, new EquipmentSetData($name));
    }

    /** @param array<string, mixed> $attributes */
    private function line(EquipmentSet $set, string $slug, array $attributes, int $position = 1): SetItem
    {
        $item = $set->items()->where('slot_id', Slot::where('slug', $slug)->value('id'))->where('position', $position)->firstOrFail();
        $item->update($attributes);

        return $item;
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('purchases.index'))->assertRedirect(route('login'));
    }

    public function test_it_orders_the_lines_flags_them_and_excludes_placeholders(): void
    {
        $user = User::factory()->create();
        $set = $this->makeSet($user);
        $this->line($set, 'hat', ['name' => 'Chapeau cher', 'priority' => 1, 'estimated_price' => 500]);
        $this->line($set, 'cloak', ['name' => 'Cape pas chère', 'priority' => 1, 'estimated_price' => 100]);
        $this->line($set, 'boots', ['name' => 'Bottes sans prix', 'priority' => 2]);
        $this->line($set, 'belt', ['name' => 'Déjà acheté', 'status' => ItemStatus::Bought, 'purchase_price' => 10]);

        $this->actingAs($user)->get(route('purchases.index', ['budget' => '300']))->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('purchases/index')
                ->where('plan.lines.0.name', 'Cape pas chère')
                ->where('plan.lines.0.cumulativeCost', 100)
                ->where('plan.lines.0.affordable', true)
                ->where('plan.lines.1.name', 'Chapeau cher')
                ->where('plan.lines.1.cumulativeCost', 600)
                ->where('plan.lines.1.affordable', false)
                ->where('plan.lines.2.unpriced', true)
                ->has('plan.lines', 3)
                ->where('plan.indicators.estimatedCost', 600)
                ->where('plan.indicators.unpricedCount', 1)
                ->where('plan.indicators.budget', 300)
                ->where('plan.indicators.remainingToFund', 300)
                ->where('plan.indicators.budgetLeft', -300)
                ->where('filters.budget', 300)
                ->where('filters.sort', 'suggested'));
    }

    public function test_without_a_budget_the_budget_indicators_are_null(): void
    {
        $user = User::factory()->create();
        $this->line($this->makeSet($user), 'hat', ['name' => 'Chapeau', 'estimated_price' => 100]);

        $this->actingAs($user)->get(route('purchases.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('plan.indicators.estimatedCost', 100)
                ->where('plan.indicators.budget', null)
                ->where('plan.indicators.remainingToFund', null)
                ->where('plan.indicators.budgetLeft', null)
                ->where('filters.budget', null));
    }

    public function test_the_budget_accepts_the_kama_notations(): void
    {
        $user = User::factory()->create();

        foreach (['90k' => 90000, '1,2m' => 1200000, '1 295 000 K' => 1295000] as $input => $expected) {
            $this->actingAs($user)->get(route('purchases.index', ['budget' => $input]))
                ->assertInertia(fn (Assert $page) => $page->where('filters.budget', $expected));
        }

        $this->actingAs($user)->get(route('purchases.index', ['budget' => 'abc']))
            ->assertInertia(fn (Assert $page) => $page->where('filters.budget', null));
    }

    public function test_filters_by_character_and_set_and_ignores_other_users_data(): void
    {
        $user = User::factory()->create();
        $first = Character::factory()->for($user)->create(['name' => 'Alpha']);
        $second = Character::factory()->for($user)->create(['name' => 'Beta']);
        $setA = $this->makeSet($user, 'Set A', $first);
        $setB = $this->makeSet($user, 'Set B', $second);
        $this->line($setA, 'hat', ['name' => 'Pour Alpha', 'estimated_price' => 10]);
        $this->line($setB, 'hat', ['name' => 'Pour Beta', 'estimated_price' => 20]);

        $stranger = User::factory()->create();
        $strangerSet = $this->makeSet($stranger);
        $this->line($strangerSet, 'hat', ['name' => 'Étranger', 'estimated_price' => 5]);

        $this->actingAs($user)->get(route('purchases.index'))
            ->assertInertia(fn (Assert $page) => $page->has('plan.lines', 2)->has('options.characters', 2)->has('options.sets', 2));

        $this->actingAs($user)->get(route('purchases.index', ['character' => $first->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('plan.lines', 1)->where('plan.lines.0.name', 'Pour Alpha')->where('filters.character', $first->id));

        $this->actingAs($user)->get(route('purchases.index', ['set' => $setB->id]))
            ->assertInertia(fn (Assert $page) => $page->has('plan.lines', 1)->where('plan.lines.0.name', 'Pour Beta'));

        // A filter naming someone else's set or character is ignored, not honoured.
        $this->actingAs($user)->get(route('purchases.index', ['set' => $strangerSet->id, 'character' => $strangerSet->character_id]))
            ->assertInertia(fn (Assert $page) => $page->has('plan.lines', 2)->where('filters.set', null)->where('filters.character', null));
    }

    public function test_the_watchlist_and_the_theoretical_inflow(): void
    {
        $user = User::factory()->create();
        $set = $this->makeSet($user);
        $this->line($set, 'hat', ['name' => 'Chapeau', 'estimated_price' => 1000]);
        $this->line($set, 'cloak', [
            'name' => 'Cape en vente', 'status' => ItemStatus::ForSale, 'purchase_price' => 100000,
            'sale_price' => 120000, 'tax_paid' => 2400, 'listed_at' => now()->subDays(5),
        ]);

        $this->actingAs($user)->get(route('purchases.index', ['budget' => '100']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('watchlist', 1)
                ->where('watchlist.0.name', 'Cape en vente')
                ->where('watchlist.0.setId', $set->id)
                ->where('watchlist.0.salePrice', 120000)
                ->where('watchlist.0.taxPaid', 2400)
                ->where('watchlist.0.netResale', 117600)
                ->where('watchlist.0.daysListed', 5)
                ->where('plan.indicators.theoreticalInflow', 120000)
                ->where('plan.indicators.remainingToFund', 900)
                ->where('plan.indicators.remainingToFundAfterSales', 0));
    }

    public function test_the_timeline_months_and_breakdowns(): void
    {
        $user = User::factory()->create();
        $set = $this->makeSet($user);
        $this->line($set, 'hat', ['name' => 'Chapeau', 'status' => ItemStatus::Equipped, 'purchase_price' => 100000, 'purchased_at' => now()]);
        $this->line($set, 'cloak', [
            'name' => 'Cape', 'status' => ItemStatus::Sold, 'purchase_price' => 100000, 'purchased_at' => now()->subMonth(),
            'sale_price' => 120000, 'tax_paid' => 2400, 'sold_at' => now(),
        ]);

        $this->actingAs($user)->get(route('purchases.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('timeline.months', 12)
                ->where('timeline.months.11.month', now()->format('Y-m'))
                ->where('timeline.months.11.spent', 100000)
                ->where('timeline.months.11.resold', 117600)
                ->where('timeline.months.10.spent', 100000)
                ->where('timeline.months.11.cumulativeNet', 82400)
                ->where('timeline.bySlot.0.amount', 100000)
                ->where('timeline.byCharacter.0.amount', 200000));
    }

    public function test_deleted_sets_and_items_are_excluded(): void
    {
        $user = User::factory()->create();
        $set = $this->makeSet($user);
        $item = $this->line($set, 'hat', ['name' => 'Chapeau', 'estimated_price' => 100]);
        $deletedSet = $this->makeSet($user, 'Supprimé');
        $this->line($deletedSet, 'hat', ['name' => 'Fantôme', 'estimated_price' => 999]);
        $deletedSet->delete();

        $this->actingAs($user)->get(route('purchases.index'))
            ->assertInertia(fn (Assert $page) => $page->has('plan.lines', 1)->has('options.sets', 1));

        $item->delete();

        $this->actingAs($user)->get(route('purchases.index'))
            ->assertInertia(fn (Assert $page) => $page->has('plan.lines', 0));
    }

    public function test_the_query_count_does_not_grow_with_the_number_of_lines(): void
    {
        $user = User::factory()->create();
        $set = $this->makeSet($user);

        $count = function () use ($user): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($user)->get(route('purchases.index', ['budget' => '1k']))->assertOk();

            return count(DB::getQueryLog());
        };

        $this->line($set, 'hat', ['name' => 'Chapeau', 'estimated_price' => 100]);
        $count(); // warm-up: the first request also loads the user's roles (shared isAdmin prop) once
        $small = $count();

        foreach (['cloak', 'amulet', 'belt', 'boots', 'weapon', 'shield'] as $slug) {
            $this->line($set, $slug, ['name' => "Pièce $slug", 'estimated_price' => 100, 'status' => ItemStatus::ToBuy]);
        }
        $this->line($set, 'ring', ['name' => 'Anneau', 'status' => ItemStatus::ForSale, 'sale_price' => 10, 'listed_at' => now(), 'purchase_price' => 5]);
        $large = $count();

        $this->assertSame($small, $large);
    }
}
