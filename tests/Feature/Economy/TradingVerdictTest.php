<?php

namespace Tests\Feature\Economy;

use App\Models\MarketOrder;
use App\Models\Server;
use App\Models\User;
use App\Models\UserSetting;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TradingVerdictTest extends TestCase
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

    /** One lot of 10 at 1 000 K: revenue 1 000 K. Tax 20 K. */
    private function closed(string $status, int $unitCost, int $minutesAgo, string $key = 'n:ble'): MarketOrder
    {
        return MarketOrder::factory()->create([
            'user_id' => $this->user->id,
            'server_id' => $this->server->id,
            'item_key' => $key,
            'item_name' => $key,
            'lots' => 1, 'lot_size' => 10, 'lot_price' => 1000,
            'unit_cost' => $unitCost, 'tax_paid' => 20,
            'status' => $status,
            'listed_at' => now()->subDays(3),
            'resolved_at' => now()->subMinutes($minutesAgo),
        ]);
    }

    public function test_every_closed_order_of_the_trading_page_has_a_verdict(): void
    {
        $this->closed(MarketOrder::SOLD, 50, 1);        // cost 500, net 480 => +96 %
        $this->closed(MarketOrder::SOLD, 95, 2);        // cost 950, net 30 => +3.16 %
        $this->closed(MarketOrder::SOLD, 100, 3);       // cost 1 000, net -20 => -2 %
        $this->closed(MarketOrder::WITHDRAWN, 50, 4);   // only the tax is lost

        $this->actingAs($this->user)->get(route('trading.index', ['server' => $this->server->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('history', 4)
                ->where('history.0.verdict', 'profitable')
                ->where('history.1.verdict', 'borderline')
                ->where('history.2.verdict', 'loss')
                ->where('history.3.verdict', 'loss'));
    }

    public function test_the_verdict_uses_the_user_thresholds(): void
    {
        $this->closed(MarketOrder::SOLD, 50, 1); // +96 %
        UserSetting::create(['user_id' => $this->user->id, 'hdv_tax_rate' => 2, 'profit_green_percent' => 200, 'profit_amber_percent' => 100, 'price_stale_days' => 14]);

        $this->actingAs($this->user)->get(route('trading.index', ['server' => $this->server->id]))
            ->assertInertia(fn (Assert $page) => $page->where('history.0.verdict', 'loss'));
    }

    public function test_the_item_history_page_judges_each_order(): void
    {
        $this->closed(MarketOrder::SOLD, 50, 1);
        $this->closed(MarketOrder::WITHDRAWN, 50, 2);
        MarketOrder::factory()->create([
            'user_id' => $this->user->id, 'server_id' => $this->server->id, 'item_key' => 'n:ble', 'item_name' => 'n:ble',
            'lots' => 1, 'lot_size' => 10, 'lot_price' => 1000, 'unit_cost' => 120, 'tax_paid' => 20,
            'status' => MarketOrder::LISTED, 'listed_at' => now()->subHours(5), // theoretical: 1 000 - 1 200 - 20 => loss
        ]);

        $this->actingAs($this->user)->get(route('trading.items.history', ['itemKey' => 'n:ble', 'server' => $this->server->id]))
            ->assertOk()
            ->assertInertia(function (Assert $page) {
                $props = $page->toArray()['props'];
                $verdicts = collect([...$props['orders'], ...$props['closedOrders']])->pluck('verdict', 'status')->all();

                $this->assertSame('profitable', $verdicts[MarketOrder::SOLD]);
                $this->assertSame('loss', $verdicts[MarketOrder::WITHDRAWN]);
                $this->assertSame('loss', $verdicts[MarketOrder::LISTED]);

                // The listed orders use the same shape as on the trading page (the actions need itemKey/itemName).
                $listed = $props['orders'][0];
                $this->assertSame('n:ble', $listed['itemKey']);
                $this->assertArrayHasKey('itemName', $listed);
                $this->assertArrayHasKey('theoreticalNet', $listed);
                $this->assertCount(2, $props['closedOrders']);
            });
    }

    public function test_the_trading_page_query_count_does_not_grow_with_the_orders(): void
    {
        $count = function (): int {
            \DB::flushQueryLog();
            \DB::enableQueryLog();
            $this->actingAs($this->user)->get(route('trading.index', ['server' => $this->server->id]))->assertOk();

            return count(\DB::getQueryLog());
        };

        $this->closed(MarketOrder::SOLD, 50, 1);
        $count(); // warm-up
        $few = $count();

        foreach (range(2, 8) as $i) {
            $this->closed(MarketOrder::SOLD, 60 + $i, $i, "n:item-$i");
        }

        $this->assertSame($few, $count());
    }
}
