<?php

namespace Tests\Feature\Economy;

use App\Models\CatalogItem;
use App\Models\MarketOrder;
use App\Models\Server;
use App\Models\User;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Production\ProductionTestCase;

class EconomyRankingsTest extends ProductionTestCase
{
    /** Blé (1001) costs 100 and Fer (1002) 200: a product with the standard recipe (3 Blé + 2 Fer, no consumable) costs 700. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->resource(1001, 'Blé');
        $this->resource(1002, 'Fer');
        $this->observe('c:'.CatalogItem::where('ankama_id', 1001)->value('id'), 100);
        $this->observe('c:'.CatalogItem::where('ankama_id', 1002)->value('id'), 200);
    }

    /** A craftable product (cost 700) whose sale price was observed. */
    private function product(string $name, string $type, int $price, ?\DateTimeInterface $at = null): CatalogItem
    {
        $item = $this->craftable($name, $type, ['ankama_id' => random_int(1_000_000, 9_000_000)], withConsumable: false);

        if ($price > 0) {
            $this->observe('c:'.$item->id, $price, at: $at);
        }

        return $item;
    }

    public function test_recipes_are_ranked_by_margin_percent(): void
    {
        $this->product('Anneau en or', 'Anneau', 1500);   // tax 30, net 1470, margin 770 => +110 %
        $this->product('Épée de fer', 'Épée', 800);       // tax 16, net 784, margin 84 => +12 %
        $this->product('Ceinture en perte', 'Ceinture', 650); // tax 13, net 637, margin -63 => -9 %

        $this->actingAs($this->user)->get(route('economy.rankings', ['server' => $this->server->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('economy/rankings')
                ->where('filters', ['kind' => 'recipes', 'server' => $this->server->id, 'profession' => null, 'days' => 90])
                ->where('thresholds', ['green' => 10, 'amber' => 0])
                ->has('recipes', 3)
                ->where('recipes.0.name', 'Anneau en or')
                ->where('recipes.0.unitCost', 700)
                ->where('recipes.0.expectedUnitPrice', 1500)
                ->where('recipes.0.marginPerUnit', 770)
                ->where('recipes.0.marginPercent', 110)
                ->where('recipes.0.verdict', 'profitable')
                ->where('recipes.0.profession', 'Bijoutier')
                ->where('recipes.0.priceAgeDays', 0)
                ->where('recipes.0.stale', false)
                ->whereType('recipes.0.imageUrl', 'string')
                ->where('recipes.1.name', 'Épée de fer')
                ->where('recipes.1.marginPercent', 12)
                ->where('recipes.2.name', 'Ceinture en perte')
                ->where('recipes.2.verdict', 'loss')
                ->where('incompleteCount', 0));
    }

    public function test_a_recipe_is_ranked_only_when_every_ingredient_has_a_price(): void
    {
        $this->product('Complet', 'Anneau', 1500);

        $cuir = $this->resource(2001, 'Cuir'); // never priced
        $unpriced = $this->craftable('Incomplet', 'Anneau', [
            'ankama_id' => 4_000_001,
            'recipe' => [
                ['item_ankama_id' => 1001, 'item_subtype' => 'resources', 'quantity' => 1],
                ['item_ankama_id' => 2001, 'item_subtype' => 'resources', 'quantity' => 1],
            ],
        ]);
        $this->observe('c:'.$unpriced->id, 5000);

        $this->actingAs($this->user)->get(route('economy.rankings', ['server' => $this->server->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('recipes', 1)
                ->where('recipes.0.name', 'Complet')
                ->where('incompleteCount', 1));

        // Once the missing ingredient is priced, the recipe appears.
        $this->observe('c:'.$cuir->id, 50);
        $this->actingAs($this->user)->get(route('economy.rankings', ['server' => $this->server->id]))
            ->assertInertia(fn (Assert $page) => $page->has('recipes', 2)->where('incompleteCount', 0));
    }

    public function test_products_without_a_sale_price_are_not_ranked_nor_counted(): void
    {
        $this->product('Sans prix de vente', 'Anneau', 0);

        $this->actingAs($this->user)->get(route('economy.rankings', ['server' => $this->server->id]))
            ->assertInertia(fn (Assert $page) => $page->has('recipes', 0)->where('incompleteCount', 0));
    }

    public function test_the_profession_filter_and_unknown_professions(): void
    {
        $this->product('Anneau en or', 'Anneau', 1500);
        $this->product('Épée de fer', 'Épée', 800);

        $this->actingAs($this->user)->get(route('economy.rankings', ['server' => $this->server->id, 'profession' => 'bijoutier']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.profession', 'bijoutier')
                ->has('recipes', 1)
                ->where('recipes.0.name', 'Anneau en or')
                ->has('professions')
                ->where('professions.0.key', 'forgeur_epees'));

        $this->actingAs($this->user)->get(route('economy.rankings', ['server' => $this->server->id, 'profession' => 'nope']))
            ->assertInertia(fn (Assert $page) => $page->where('filters.profession', null)->has('recipes', 2));
    }

    public function test_old_sale_prices_fall_out_of_the_period_and_are_flagged_stale(): void
    {
        $this->product('Récent', 'Anneau', 1500, now()->subDays(20));
        $this->product('Ancien', 'Épée', 900, now()->subDays(60));

        $this->actingAs($this->user)->get(route('economy.rankings', ['server' => $this->server->id, 'days' => 30]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.days', 30)
                ->has('recipes', 1)
                ->where('recipes.0.name', 'Récent')
                ->where('recipes.0.priceAgeDays', 20)
                ->where('recipes.0.stale', true));  // older than the 14 days of the default setting

        $this->actingAs($this->user)->get(route('economy.rankings', ['server' => $this->server->id, 'days' => 90]))
            ->assertInertia(fn (Assert $page) => $page->has('recipes', 2));

        $this->actingAs($this->user)->get(route('economy.rankings', ['server' => $this->server->id, 'days' => 7]))
            ->assertInertia(fn (Assert $page) => $page->where('filters.days', 90)); // unsupported value => default
    }

    public function test_prices_of_another_server_or_user_are_not_used(): void
    {
        $item = $this->craftable('Anneau en or', 'Anneau', ['ankama_id' => 5_000_001], withConsumable: false);
        $other = Server::query()->where('id', '!=', $this->server->id)->firstOrFail();
        $this->observe('c:'.$item->id, 1500, server: $other);                       // wrong server
        $this->observe('c:'.$item->id, 1500, user: User::factory()->create());      // wrong user

        $this->actingAs($this->user)->get(route('economy.rankings', ['server' => $this->server->id]))
            ->assertInertia(fn (Assert $page) => $page->has('recipes', 0));

        $this->actingAs($this->user)->get(route('economy.rankings', ['server' => $other->id]))
            ->assertInertia(fn (Assert $page) => $page->has('recipes', 0)->where('incompleteCount', 1)); // product priced there, ingredients not
    }

    public function test_the_default_server_is_the_one_of_the_latest_activity(): void
    {
        $this->actingAs($this->user)->get(route('economy.rankings'))
            ->assertInertia(fn (Assert $page) => $page->where('filters.server', $this->server->id));
    }

    public function test_orders_are_aggregated_by_item_over_the_period(): void
    {
        $make = fn (string $status, int $unitCost, \DateTimeInterface $resolved, string $key = 'n:ble', int $tax = 20) => MarketOrder::factory()->create([
            'user_id' => $this->user->id, 'server_id' => $this->server->id, 'item_key' => $key, 'item_name' => Str::of($key)->after(':')->toString(),
            'lots' => 1, 'lot_size' => 10, 'lot_price' => 1000, 'unit_cost' => $unitCost, 'tax_paid' => $tax,
            'status' => $status, 'listed_at' => $resolved->copy()->subDays(4), 'resolved_at' => $resolved,
        ]);

        $make(MarketOrder::SOLD, 50, now()->subDays(2));              // revenue 1 000, cost 500, net 480
        $make(MarketOrder::SOLD, 70, now()->subDays(1));              // cost 700, net 280
        $make(MarketOrder::WITHDRAWN, 50, now()->subHours(3));         // -20
        $make(MarketOrder::SOLD, 100, now()->subDays(3), 'n:fer');    // cost 1 000, net -20
        $make(MarketOrder::SOLD, 10, now()->subDays(200), 'n:vieux'); // outside of the 90 days
        MarketOrder::factory()->create(['user_id' => $this->user->id, 'server_id' => $this->server->id, 'item_key' => 'n:ble', 'status' => MarketOrder::LISTED]); // still listed: ignored

        $this->actingAs($this->user)->get(route('economy.rankings', ['server' => $this->server->id, 'kind' => 'orders']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.kind', 'orders')
                ->has('orders', 2)
                ->where('orders.0.itemKey', 'n:ble')
                ->where('orders.0.ordersCount', 3)
                ->where('orders.0.units', 20)
                ->where('orders.0.net', 740)                   // 480 + 280 - 20
                ->where('orders.0.marginPercent', 61.67)        // 740 / (500 + 700)
                ->where('orders.0.avgDaysToSell', 4)
                ->where('orders.0.verdict', 'profitable')
                ->where('orders.1.itemKey', 'n:fer')
                ->where('orders.1.net', -20)
                ->where('orders.1.verdict', 'loss')
                ->where('incompleteCount', 0));
    }

    public function test_the_ranking_queries_do_not_grow_with_the_catalogue(): void
    {
        $count = function (): int {
            \DB::flushQueryLog();
            \DB::enableQueryLog();
            $this->actingAs($this->user)->get(route('economy.rankings', ['server' => $this->server->id]))->assertOk();

            return count(\DB::getQueryLog());
        };

        $this->product('Premier', 'Anneau', 1500);
        $count(); // warm-up
        $few = $count();

        foreach (['Deuxième' => 'Épée', 'Troisième' => 'Cape', 'Quatrième' => 'Bottes', 'Cinquième' => 'Chapeau'] as $name => $type) {
            $this->product($name, $type, 900);
        }

        $this->assertSame($few, $count());
    }
}
