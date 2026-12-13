<?php

namespace Tests\Feature\Economy;

use App\Domain\Sets\ItemStatus;
use App\Models\Character;
use App\Models\EquipmentSet;
use App\Models\MarketOrder;
use App\Models\Server;
use App\Models\SetItem;
use App\Models\StockLot;
use App\Models\User;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EconomyOverviewTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Server $server;

    private Server $otherServer;

    private Character $character;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ReferenceDataSeeder::class);
        $this->user = User::factory()->create();
        [$this->server, $this->otherServer] = Server::query()->orderBy('id')->limit(2)->get()->all();
        $this->character = Character::factory()->for($this->user)->create(['server_id' => $this->server->id]);
    }

    /** @param array<string, mixed> $attributes */
    private function item(Character $character, array $attributes): SetItem
    {
        $set = EquipmentSet::factory()->for($character)->create();

        return SetItem::factory()->for($set)->create($attributes);
    }

    private function order(User $user, Server $server, string $status, int $unitCost, \DateTimeInterface $resolvedAt, int $tax = 20): MarketOrder
    {
        return MarketOrder::factory()->create([
            'user_id' => $user->id, 'server_id' => $server->id,
            'lots' => 1, 'lot_size' => 10, 'lot_price' => 1000, 'unit_cost' => $unitCost, 'tax_paid' => $tax,
            'status' => $status, 'listed_at' => $resolvedAt, 'resolved_at' => $resolvedAt,
        ]);
    }

    private function seedScenario(): void
    {
        $lastMonth = now()->startOfMonth()->subDays(5);

        // Stuff: A bought now, B bought last month and sold now (800 - 16 tax), C bought now and still for sale (tax 6 lost).
        $this->item($this->character, ['status' => ItemStatus::Bought, 'purchase_price' => 1000, 'purchased_at' => now()]);
        $this->item($this->character, ['status' => ItemStatus::Sold, 'purchase_price' => 500, 'purchased_at' => $lastMonth, 'sale_price' => 800, 'tax_paid' => 16, 'listed_at' => $lastMonth, 'sold_at' => now()]);
        $this->item($this->character, ['status' => ItemStatus::ForSale, 'purchase_price' => 300, 'purchased_at' => now(), 'sale_price' => 400, 'tax_paid' => 6, 'listed_at' => now()]);

        // Trading: a sale this month (net 480), a withdrawal last month (-30).
        $this->order($this->user, $this->server, MarketOrder::SOLD, 50, now());
        $this->order($this->user, $this->server, MarketOrder::WITHDRAWN, 50, $lastMonth, 30);

        // Production: a batch of 10 crafted at 70 each this month.
        StockLot::factory()->create(['user_id' => $this->user->id, 'server_id' => $this->server->id, 'source' => 'craft', 'quantity_initial' => 10, 'quantity_remaining' => 10, 'unit_cost' => 70, 'acquired_at' => now()]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('economy.overview'))->assertRedirect(route('login'));
        $this->get(route('economy.rankings'))->assertRedirect(route('login'));
    }

    public function test_the_overview_aggregates_stuff_trading_and_production_by_month(): void
    {
        $this->seedScenario();
        $thisMonth = now()->format('Y-m');
        $lastMonth = now()->startOfMonth()->subDays(5)->format('Y-m');

        $this->actingAs($this->user)->get(route('economy.overview', ['months' => 6]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('economy/overview')
                ->where('filters', ['server' => null, 'months' => 6])
                ->has('servers')
                ->has('months', 6)
                ->where('months.5.month', $thisMonth)
                ->where('months.5.stuffSpent', 1300)
                ->where('months.5.stuffResold', 784)
                ->where('months.5.stuffNet', 522)         // 1 300 - 784 + 6 lost in tax
                ->where('months.5.tradingNet', 480)
                ->where('months.5.tradingTaxes', 20)
                ->where('months.5.productionCost', 700)
                ->where('months.5.total', -42)             // 480 - 522: production is informative only
                ->where('months.4.month', $lastMonth)
                ->where('months.4.stuffSpent', 500)
                ->where('months.4.stuffNet', 500)
                ->where('months.4.tradingNet', -30)
                ->where('months.4.total', -530)
                ->where('months.0.total', 0)
                ->where('totals', ['stuffNet' => 1022, 'tradingNet' => 450, 'productionCost' => 700, 'total' => -572])
                ->where('taxRate', 2));
    }

    public function test_the_months_filter_accepts_6_12_and_24_only(): void
    {
        foreach ([[6, 6], [12, 12], [24, 24], [3, 12], [null, 12]] as [$asked, $expected]) {
            $this->actingAs($this->user)->get(route('economy.overview', $asked === null ? [] : ['months' => $asked]))
                ->assertInertia(fn (Assert $page) => $page->where('filters.months', $expected)->has('months', $expected));
        }
    }

    public function test_the_server_filter_limits_trading_production_and_the_characters_stuff(): void
    {
        $this->seedScenario();
        $other = Character::factory()->for($this->user)->create(['server_id' => $this->otherServer->id]);
        $this->item($other, ['status' => ItemStatus::Bought, 'purchase_price' => 7777, 'purchased_at' => now()]);
        $this->order($this->user, $this->otherServer, MarketOrder::SOLD, 10, now());
        StockLot::factory()->create(['user_id' => $this->user->id, 'server_id' => $this->otherServer->id, 'source' => 'craft', 'quantity_initial' => 1, 'quantity_remaining' => 1, 'unit_cost' => 5000, 'acquired_at' => now()]);

        $this->actingAs($this->user)->get(route('economy.overview', ['server' => $this->server->id, 'months' => 6]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.server', $this->server->id)
                ->where('months.5.stuffSpent', 1300)
                ->where('months.5.tradingNet', 480)
                ->where('months.5.productionCost', 700)
                ->has('byCharacter', 1)
                ->where('byCharacter.0.id', $this->character->id));

        // Without a filter, everything is counted.
        $this->actingAs($this->user)->get(route('economy.overview', ['months' => 6]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('months.5.stuffSpent', 1300 + 7777)
                ->where('months.5.productionCost', 700 + 5000)
                ->has('byCharacter', 2));
    }

    public function test_by_character_gives_the_net_cost_of_the_stuff(): void
    {
        $this->seedScenario();

        // invested 1800 (1000 + 500 + 300) - resold 784 + tax lost on unsold 6
        $this->actingAs($this->user)->get(route('economy.overview'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('byCharacter.0.name', $this->character->name)
                ->where('byCharacter.0.stuffNet', 1022));
    }

    public function test_another_users_data_is_never_counted(): void
    {
        $this->seedScenario();
        $stranger = User::factory()->create();
        $strangerCharacter = Character::factory()->for($stranger)->create(['server_id' => $this->server->id]);
        $this->item($strangerCharacter, ['status' => ItemStatus::Bought, 'purchase_price' => 99999, 'purchased_at' => now()]);
        $this->order($stranger, $this->server, MarketOrder::SOLD, 1, now());

        $this->actingAs($this->user)->get(route('economy.overview', ['months' => 6]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('months.5.stuffSpent', 1300)
                ->where('months.5.tradingNet', 480)
                ->has('byCharacter', 1));

        $this->actingAs($stranger)->get(route('economy.overview', ['months' => 6]))
            ->assertInertia(fn (Assert $page) => $page->where('months.5.stuffSpent', 99999));
    }

    public function test_soft_deleted_sets_and_old_activity_are_ignored(): void
    {
        $set = EquipmentSet::factory()->for($this->character)->create();
        SetItem::factory()->for($set)->create(['status' => ItemStatus::Bought, 'purchase_price' => 5000, 'purchased_at' => now()]);
        $set->delete();
        $this->item($this->character, ['status' => ItemStatus::Bought, 'purchase_price' => 100, 'purchased_at' => now()->subMonths(30)]);

        $this->actingAs($this->user)->get(route('economy.overview', ['months' => 24]))
            ->assertInertia(fn (Assert $page) => $page->where('totals.stuffNet', 0));
    }

    public function test_the_overview_query_count_does_not_grow_with_the_data(): void
    {
        $count = function (): int {
            \DB::flushQueryLog();
            \DB::enableQueryLog();
            $this->actingAs($this->user)->get(route('economy.overview'))->assertOk();

            return count(\DB::getQueryLog());
        };

        $this->seedScenario();
        $count(); // warm-up
        $few = $count();

        foreach (range(1, 6) as $i) {
            $this->item($this->character, ['status' => ItemStatus::Bought, 'purchase_price' => 10 * $i, 'purchased_at' => now()]);
            $this->order($this->user, $this->server, MarketOrder::SOLD, 10, now());
        }

        $this->assertSame($few, $count());
    }
}
