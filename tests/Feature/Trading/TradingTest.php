<?php

namespace Tests\Feature\Trading;

use App\Actions\Economy\UpdateHdvTaxRate;
use App\Models\CatalogItem;
use App\Models\Character;
use App\Models\MarketOrder;
use App\Models\PriceObservation;
use App\Models\Server;
use App\Models\Slot;
use App\Models\StockLot;
use App\Models\User;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TradingTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Server $server;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ReferenceDataSeeder::class);
        $this->user = User::factory()->create();
        $this->server = Server::query()->orderBy('id')->firstOrFail();
    }

    /** @param array<string, mixed> $overrides */
    private function buy(array $overrides = [], ?User $user = null)
    {
        return $this->actingAs($user ?? $this->user)->post(route('trading.purchases.store'), array_merge([
            'server_id' => $this->server->id,
            'item_name' => 'Blé',
            'lots' => 10,
            'lot_size' => 10,
            'lot_price' => 500,
        ], $overrides));
    }

    /** @param array<string, mixed> $overrides */
    private function listOrder(array $overrides = [], ?User $user = null)
    {
        return $this->actingAs($user ?? $this->user)->post(route('trading.orders.store'), array_merge([
            'server_id' => $this->server->id,
            'item_key' => 'n:ble',
            'lots' => 2,
            'lot_size' => 10,
            'lot_price' => 1000,
        ], $overrides));
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('trading.index'))->assertRedirect(route('login'));
        $this->post(route('trading.purchases.store'), [])->assertRedirect(route('login'));
        $this->get(route('trading.item-search'))->assertRedirect(route('login'));
    }

    public function test_a_purchase_adds_stock_and_a_price_observation(): void
    {
        $this->buy()->assertSessionHasNoErrors();

        $lot = StockLot::firstOrFail();
        $this->assertSame('n:ble', $lot->item_key);
        $this->assertSame(100, $lot->quantity_initial);
        $this->assertSame(100, $lot->quantity_remaining);
        $this->assertSame(50, $lot->unit_cost);
        $this->assertSame($this->user->id, $lot->user_id);

        $observation = PriceObservation::firstOrFail();
        $this->assertSame('purchase', $observation->source);
        $this->assertSame(500, $observation->lot_price);
        $this->assertSame(50, $observation->unit_price);
        $this->assertSame(10, $observation->lot_size);
    }

    public function test_prices_accept_kama_notations_and_catalogue_items_give_their_name(): void
    {
        $item = CatalogItem::factory()->create(['name' => 'Fer', 'category' => 'resource']);

        $this->buy(['item_name' => null, 'catalog_item_id' => $item->id, 'lot_price' => '1,2k', 'lots' => 1, 'lot_size' => 1])
            ->assertSessionHasNoErrors();

        $lot = StockLot::firstOrFail();
        $this->assertSame('c:'.$item->id, $lot->item_key);
        $this->assertSame('Fer', $lot->item_name);
        $this->assertSame(1200, $lot->unit_cost);
    }

    public function test_purchase_validation(): void
    {
        $this->buy(['lot_size' => 7, 'lots' => 0, 'item_name' => null])
            ->assertSessionHasErrors(['lot_size', 'lots', 'item_name']);

        $this->buy(['server_id' => 99999])->assertSessionHasErrors('server_id');
        $this->assertSame(0, StockLot::count());
    }

    public function test_a_character_must_belong_to_the_user_and_to_the_server(): void
    {
        $other = Server::query()->where('id', '!=', $this->server->id)->firstOrFail();
        $mine = Character::factory()->for($this->user)->create(['server_id' => $other->id]);
        $notMine = Character::factory()->create(['server_id' => $this->server->id]);

        $this->buy(['character_id' => $mine->id])->assertSessionHasErrors('character_id');
        $this->buy(['character_id' => $notMine->id])->assertSessionHasErrors('character_id');
        $this->assertSame(0, StockLot::count());

        $good = Character::factory()->for($this->user)->create(['server_id' => $this->server->id]);
        $this->buy(['character_id' => $good->id])->assertSessionHasNoErrors();
        $this->assertSame($good->id, StockLot::firstOrFail()->character_id);
    }

    public function test_listing_takes_the_weighted_average_cost_and_pays_the_tax(): void
    {
        $this->buy(['lots' => 10, 'lot_size' => 10, 'lot_price' => 500]);      // 100 units at 50
        $this->buy(['lots' => 10, 'lot_size' => 10, 'lot_price' => 700]);      // 100 units at 70

        $this->listOrder(['lots' => 15, 'lot_size' => 10, 'lot_price' => 1000])->assertSessionHasNoErrors();

        $order = MarketOrder::firstOrFail();
        $this->assertSame('listed', $order->status);
        $this->assertSame(60, $order->unit_cost);                    // (100*50 + 100*70) / 200
        $this->assertSame(300, $order->tax_paid);                    // 2 % of 15 000
        $this->assertSame(2.0, $order->tax_rate);

        // 150 units taken, oldest lot first: the whole first lot, then half of the second one.
        $this->assertSame(0, StockLot::oldest('id')->firstOrFail()->quantity_remaining);
        $this->assertSame(50, StockLot::latest('id')->firstOrFail()->quantity_remaining);

        $listing = PriceObservation::where('source', 'listing')->firstOrFail();
        $this->assertSame(100, $listing->unit_price);
    }

    public function test_the_user_tax_rate_is_used(): void
    {
        app(UpdateHdvTaxRate::class)->handle($this->user, 0.0);
        $this->buy();

        $this->listOrder(['lots' => 1])->assertSessionHasNoErrors();

        $this->assertSame(0, MarketOrder::firstOrFail()->tax_paid);
    }

    public function test_listing_needs_enough_stock(): void
    {
        $this->listOrder()->assertSessionHasErrors('lots');          // no stock at all

        $this->buy(['lots' => 1, 'lot_size' => 10]);                 // 10 units
        $this->listOrder(['lots' => 2, 'lot_size' => 10])->assertSessionHasErrors('lots');

        $this->assertSame(0, MarketOrder::count());
        $this->assertSame(10, StockLot::firstOrFail()->quantity_remaining);
    }

    public function test_an_item_key_must_be_valid(): void
    {
        $this->listOrder(['item_key' => 'garbage'])->assertSessionHasErrors('item_key');
    }

    public function test_relisting_pays_the_tax_again_and_adds_it(): void
    {
        $this->buy();
        $this->listOrder(['lots' => 2, 'lot_price' => 1000]);        // tax 40
        $order = MarketOrder::firstOrFail();

        $this->actingAs($this->user)->patch(route('trading.orders.relist', $order), ['lot_price' => '900'])
            ->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame(900, $order->lot_price);
        $this->assertSame(40 + 36, $order->tax_paid);
        $this->assertSame(2, PriceObservation::where('source', 'listing')->count());
    }

    public function test_selling_marks_the_order_sold_and_it_cannot_be_changed_afterwards(): void
    {
        $this->buy();
        $this->listOrder();
        $order = MarketOrder::firstOrFail();

        $this->actingAs($this->user)->post(route('trading.orders.sell', $order))->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame('sold', $order->status);
        $this->assertNotNull($order->resolved_at);

        $this->actingAs($this->user)->post(route('trading.orders.sell', $order))->assertSessionHasErrors('order');
        $this->actingAs($this->user)->post(route('trading.orders.withdraw', $order))->assertSessionHasErrors('order');
        $this->actingAs($this->user)->patch(route('trading.orders.relist', $order), ['lot_price' => 5])->assertSessionHasErrors('order');
    }

    public function test_withdrawing_returns_the_units_to_the_stock_at_cost_and_keeps_the_tax(): void
    {
        $this->buy();                                                 // 100 units at 50
        $this->listOrder(['lots' => 3, 'lot_size' => 10]);            // 30 units out
        $order = MarketOrder::firstOrFail();
        $this->assertSame(70, StockLot::firstOrFail()->quantity_remaining);

        $this->actingAs($this->user)->post(route('trading.orders.withdraw', $order))->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame('withdrawn', $order->status);
        $this->assertSame(60, $order->tax_paid);                      // 2 % of 3 000, not refunded

        $back = StockLot::latest('id')->firstOrFail();
        $this->assertSame(30, $back->quantity_remaining);
        $this->assertSame(50, $back->unit_cost);
        $this->assertSame(100, StockLot::sum('quantity_remaining'));
    }

    public function test_the_overview_exposes_stock_orders_history_and_totals(): void
    {
        $this->buy();                                                 // 100 units at 50 = 5 000
        $this->listOrder(['lots' => 2, 'lot_size' => 10, 'lot_price' => 1000]);   // 20 units, tax 40
        $sold = MarketOrder::firstOrFail();
        $this->listOrder(['lots' => 1, 'lot_size' => 10, 'lot_price' => 800]);    // 10 units, tax 16
        $this->actingAs($this->user)->post(route('trading.orders.sell', $sold));

        $this->actingAs($this->user)->get(route('trading.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('trading/index')
                ->where('server.id', $this->server->id)
                ->has('servers')
                ->has('stock', 1)
                ->where('stock.0.itemKey', 'n:ble')
                ->where('stock.0.quantity', 70)
                ->where('stock.0.avgCost', 50)
                ->where('stock.0.value', 3500)
                ->where('stock.0.imageUrl', null)
                ->has('orders', 1)
                ->where('orders.0.units', 10)
                ->where('orders.0.theoreticalRevenue', 800)
                ->where('orders.0.theoreticalNet', 800 - 500 - 16)
                ->has('history', 1)
                ->where('history.0.status', 'sold')
                ->where('history.0.revenue', 2000)
                ->where('history.0.net', 2000 - 1000 - 40)
                ->where('history.0.marginPercent', 96)
                ->where('summary.realizedNet', 960)
                ->where('summary.taxesPaid', 56)
                ->where('summary.stockValue', 3500)
                ->where('summary.theoreticalNet', 284)
                ->where('summary.soldCount', 1)
                ->where('taxRate', 2)
                ->has('characters'));
    }

    public function test_the_default_server_is_the_one_of_the_latest_activity_and_can_be_forced(): void
    {
        $other = Server::query()->where('id', '!=', $this->server->id)->firstOrFail();
        $this->buy(['server_id' => $other->id]);

        $this->actingAs($this->user)->get(route('trading.index'))
            ->assertInertia(fn (Assert $page) => $page->where('server.id', $other->id)->has('stock', 1));

        $this->actingAs($this->user)->get(route('trading.index', ['server' => $this->server->id]))
            ->assertInertia(fn (Assert $page) => $page->where('server.id', $this->server->id)->has('stock', 0));
    }

    public function test_the_default_server_falls_back_to_the_first_character_then_the_first_server(): void
    {
        $this->actingAs($this->user)->get(route('trading.index'))
            ->assertInertia(fn (Assert $page) => $page->where('server.id', $this->server->id));

        $other = Server::query()->where('id', '!=', $this->server->id)->firstOrFail();
        Character::factory()->for($this->user)->create(['server_id' => $other->id]);

        $this->actingAs($this->user)->get(route('trading.index'))
            ->assertInertia(fn (Assert $page) => $page->where('server.id', $other->id));
    }

    public function test_servers_and_users_are_isolated(): void
    {
        $other = Server::query()->where('id', '!=', $this->server->id)->firstOrFail();
        $this->buy();                                                  // my stock on server A
        $this->buy(['server_id' => $other->id, 'item_name' => 'Orge']);
        $stranger = User::factory()->create();
        $this->buy(['item_name' => 'Frêne'], $stranger);

        $this->listOrder(['server_id' => $other->id])->assertSessionHasErrors('lots');   // no "Blé" on server B
        $this->listOrder([], $stranger)->assertSessionHasErrors('lots');                 // the stranger never bought "Blé"

        $this->actingAs($this->user)->get(route('trading.index', ['server' => $this->server->id]))
            ->assertInertia(fn (Assert $page) => $page->has('stock', 1)->where('stock.0.itemName', 'Blé'));
    }

    public function test_other_users_cannot_touch_my_orders(): void
    {
        $this->buy();
        $this->listOrder();
        $order = MarketOrder::firstOrFail();
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->post(route('trading.orders.sell', $order))->assertForbidden();
        $this->actingAs($stranger)->post(route('trading.orders.withdraw', $order))->assertForbidden();
        $this->actingAs($stranger)->patch(route('trading.orders.relist', $order), ['lot_price' => 10])->assertForbidden();

        $this->assertSame('listed', $order->fresh()->status);
    }

    public function test_price_observations_and_the_history_page(): void
    {
        foreach ([[1, 100, '2026-12-01'], [10, 800, '2026-12-02'], [1, 120, '2026-12-03']] as [$size, $price, $date]) {
            $this->actingAs($this->user)->post(route('trading.prices.store'), [
                'server_id' => $this->server->id, 'item_name' => 'Blé', 'lot_size' => $size, 'lot_price' => $price,
            ])->assertSessionHasNoErrors();
        }
        PriceObservation::query()->orderBy('id')->get()->each(
            fn (PriceObservation $o, int $i) => $o->update(['observed_at' => now()->subDays(3 - $i)]),
        );

        $this->actingAs($this->user)->get(route('trading.items.history', ['itemKey' => 'n:ble', 'server' => $this->server->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('trading/history')
                ->where('server.id', $this->server->id)
                ->where('item.itemKey', 'n:ble')
                ->where('item.itemName', 'Blé')
                ->where('item.imageUrl', null)
                ->where('days', 90)
                ->has('servers')
                ->where('taxRate', 2)
                ->has('observations', 3)
                ->where('observations.0.unitPrice', 100)
                ->where('observations.1.unitPrice', 80)
                ->where('observations.1.lotSize', 10)
                ->where('observations.2.unitPrice', 120)
                ->where('stats.min', 80)
                ->where('stats.max', 120)
                ->where('stats.avg', 100)
                ->where('stats.last', 120)
                ->where('stats.count', 3)
                ->where('stock.quantity', 0)
                ->has('orders', 0));
    }

    public function test_the_history_window_and_the_other_users_observations(): void
    {
        $this->actingAs($this->user)->post(route('trading.prices.store'), ['server_id' => $this->server->id, 'item_name' => 'Blé', 'lot_size' => 1, 'lot_price' => 100]);
        PriceObservation::firstOrFail()->update(['observed_at' => now()->subDays(40)]);
        PriceObservation::factory()->create(['server_id' => $this->server->id, 'item_key' => 'n:ble']);   // someone else's

        $this->actingAs($this->user)->get(route('trading.items.history', ['itemKey' => 'n:ble', 'server' => $this->server->id, 'days' => 30]))
            ->assertInertia(fn (Assert $page) => $page->where('days', 30)->has('observations', 0)->where('stats', null));

        $this->actingAs($this->user)->get(route('trading.items.history', ['itemKey' => 'n:ble', 'server' => $this->server->id, 'days' => 90]))
            ->assertInertia(fn (Assert $page) => $page->has('observations', 1));
    }

    public function test_item_search_finds_resources_and_equipment_accent_insensitively(): void
    {
        $resource = CatalogItem::factory()->create(['name' => 'Fer à Cheval', 'search_name' => 'fer a cheval', 'category' => 'resource', 'level' => 12]);
        CatalogItem::factory()->create(['name' => 'Épée de Fer', 'search_name' => 'epee de fer', 'category' => 'equipment']);
        CatalogItem::factory()->create(['name' => 'Fer inactif', 'search_name' => 'fer inactif', 'category' => 'resource', 'is_active' => false]);
        CatalogItem::factory()->create(['name' => 'Bois', 'search_name' => 'bois', 'category' => 'resource']);

        $response = $this->actingAs($this->user)->getJson(route('trading.item-search', ['q' => 'fer']))->assertOk();

        $names = collect($response->json())->pluck('name')->all();
        $this->assertSame(['Fer à Cheval', 'Épée de Fer'], $names);   // prefix match first
        $this->assertSame('c:'.$resource->id, $response->json('0.key'));
        $this->assertSame('resource', $response->json('0.category'));
        $this->assertSame(12, $response->json('0.level'));
        $this->assertSame($resource->id, $response->json('0.catalogItemId'));
        $this->assertStringContainsString('/catalog/'.$resource->id.'/image', $response->json('0.imageUrl'));

        $this->actingAs($this->user)->getJson(route('trading.item-search', ['q' => 'feR a']))->assertJsonCount(1);
        $this->actingAs($this->user)->getJson(route('trading.item-search', ['q' => '']))->assertExactJson([]);
    }

    public function test_the_item_search_can_be_limited_to_an_equipment_slot(): void
    {
        $this->seed(ReferenceDataSeeder::class);
        $hat = Slot::where('slug', 'hat')->firstOrFail();
        $cloak = Slot::where('slug', 'cloak')->firstOrFail();
        CatalogItem::factory()->create(['name' => 'Coiffe Test', 'search_name' => 'coiffe test', 'slot_id' => $hat->id]);
        CatalogItem::factory()->create(['name' => 'Cape Test', 'search_name' => 'cape test', 'slot_id' => $cloak->id]);

        $names = fn (array $query) => collect($this->actingAs($this->user)->getJson(route('trading.item-search', $query))->json())->pluck('name')->all();

        $this->assertSame(['Coiffe Test'], $names(['q' => 'test', 'slot' => 'hat']));
        $this->assertEqualsCanonicalizing(['Coiffe Test', 'Cape Test'], $names(['q' => 'test']));
    }

    public function test_the_item_search_is_limited_to_ten_results(): void
    {
        CatalogItem::factory()->count(14)->sequence(fn ($s) => ['name' => 'Bois '.$s->index, 'search_name' => 'bois '.$s->index, 'category' => 'resource'])->create();

        $this->actingAs($this->user)->getJson(route('trading.item-search', ['q' => 'bois']))->assertJsonCount(10);
    }

    public function test_the_overview_query_count_does_not_grow_with_the_number_of_items(): void
    {
        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($this->user)->get(route('trading.index', ['server' => $this->server->id]))->assertOk();

            return count(DB::getQueryLog());
        };

        $this->buy(['item_name' => 'Blé']);
        $this->listOrder();
        $count();                                                       // warm-up: the first request also loads the user's roles once
        $few = $count();

        foreach (['Orge', 'Seigle', 'Houblon', 'Lin', 'Chanvre'] as $name) {
            $this->buy(['item_name' => $name]);
            $this->listOrder(['item_key' => 'n:'.strtolower($name)]);
        }

        $this->assertSame($few, $count());
    }
}
