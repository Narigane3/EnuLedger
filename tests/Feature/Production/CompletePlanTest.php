<?php

namespace Tests\Feature\Production;

use App\Models\CatalogItem;
use App\Models\MarketOrder;
use App\Models\ProductionPlan;
use App\Models\Server;
use App\Models\StockLot;

class CompletePlanTest extends ProductionTestCase
{
    private function keyOf(int $ankamaId): string
    {
        return 'c:'.CatalogItem::where('ankama_id', $ankamaId)->value('id');
    }

    public function test_an_incomplete_plan_cannot_be_completed(): void
    {
        $plan = $this->plan($this->craftable());

        $this->actingAs($this->user)->post(route('production.plans.complete', $plan))->assertSessionHasErrors('plan');

        $this->assertSame('planned', $plan->fresh()->status);
        $this->assertSame(0, StockLot::count());
    }

    public function test_completing_creates_the_product_lot_at_the_plan_unit_cost(): void
    {
        $item = $this->craftable();
        $plan = $this->plan($item, 4);
        $this->priceEverything($plan);
        $this->actingAs($this->user)->patch(route('production.plans.update', $plan), ['tool_cost' => '4000']);

        $this->actingAs($this->user)->post(route('production.plans.complete', $plan))->assertSessionHasNoErrors();

        $plan->refresh();
        $this->assertSame('crafted', $plan->status);
        $this->assertNotNull($plan->crafted_at);

        $lot = StockLot::where('item_key', 'c:'.$item->id)->firstOrFail();
        $this->assertSame($this->user->id, $lot->user_id);
        $this->assertSame($this->server->id, $lot->server_id);
        $this->assertSame('craft', $lot->source);
        $this->assertSame(4, $lot->quantity_initial);
        $this->assertSame(4, $lot->quantity_remaining);
        $this->assertSame(3 * 100 + 2 * 200 + 50 + 1000, $lot->unit_cost, 'materials + annex spread over 4 units');
        $this->assertSame($item->name, $lot->item_name);
        $this->assertSame($item->id, $lot->catalog_item_id);
    }

    public function test_completing_consumes_the_ingredient_stock_oldest_lots_first(): void
    {
        $plan = $this->plan($this->craftable(withConsumable: false), 2);
        $ble = $this->keyOf(1001);
        $fer = $this->keyOf(1002);
        $this->observe($ble, 100);
        $this->observe($fer, 200);
        $old = $this->stock($ble, 4, 90, at: now()->subDays(3));
        $new = $this->stock($ble, 10, 110, at: now()->subDay());
        $ironLot = $this->stock($fer, 3, 190);

        $this->actingAs($this->user)->post(route('production.plans.complete', $plan))->assertSessionHasNoErrors();

        // 2 products need 6 Blé and 4 Fer
        $this->assertSame(0, $old->fresh()->quantity_remaining);
        $this->assertSame(8, $new->fresh()->quantity_remaining);
        $this->assertSame(0, $ironLot->fresh()->quantity_remaining, 'only the 3 units in stock are consumed, the rest was bought elsewhere');
    }

    public function test_harvested_units_are_not_taken_from_the_stock(): void
    {
        $plan = $this->plan($this->craftable(withConsumable: false), 10);
        $ble = $this->keyOf(1001);
        $this->observe($ble, 100);
        $this->observe($this->keyOf(1002), 200);
        $line = $plan->lines()->orderBy('id')->firstOrFail();
        $this->actingAs($this->user)->patch(route('production.plans.lines.update', [$plan, $line]), ['supply_mode' => 'mixed', 'harvested_share' => 50]);
        $stock = $this->stock($ble, 100, 100);

        $this->actingAs($this->user)->post(route('production.plans.complete', $plan))->assertSessionHasNoErrors();

        // 30 Blé needed, half harvested: only 15 leave the stock
        $this->assertSame(85, $stock->fresh()->quantity_remaining);
    }

    public function test_other_servers_stock_is_untouched(): void
    {
        $plan = $this->plan($this->craftable(withConsumable: false));
        $this->observe($this->keyOf(1001), 100);
        $this->observe($this->keyOf(1002), 200);
        $otherServer = Server::factory()->create();
        $foreign = $this->stock($this->keyOf(1001), 50, 10, server: $otherServer);

        $this->actingAs($this->user)->post(route('production.plans.complete', $plan))->assertSessionHasNoErrors();

        $this->assertSame(50, $foreign->fresh()->quantity_remaining);
    }

    public function test_a_crafted_plan_cannot_be_completed_twice_or_edited(): void
    {
        $plan = $this->plan($this->craftable());
        $this->priceEverything($plan);
        $this->actingAs($this->user)->post(route('production.plans.complete', $plan))->assertSessionHasNoErrors();
        $lines = $plan->lines()->orderBy('id')->get();

        $this->actingAs($this->user)->post(route('production.plans.complete', $plan))->assertSessionHasErrors('plan');
        $this->actingAs($this->user)->patch(route('production.plans.update', $plan), ['quantity' => 9])->assertSessionHasErrors('plan');
        $this->actingAs($this->user)->patch(route('production.plans.lines.update', [$plan, $lines[0]]), ['supply_mode' => 'harvest'])->assertSessionHasErrors('plan');

        $this->actingAs($this->user)->patch(route('production.plans.update', $plan), ['notes' => 'Vendu en 2 jours'])->assertSessionHasNoErrors();
        $this->assertSame('Vendu en 2 jours', $plan->fresh()->notes);
        $this->assertSame(1, $plan->fresh()->quantity);
        $this->assertSame(1, StockLot::where('source', 'craft')->count());
    }

    public function test_the_product_can_then_be_listed_with_the_trading_module(): void
    {
        $item = $this->craftable();
        $plan = $this->plan($item, 10);
        $this->priceEverything($plan);
        $this->actingAs($this->user)->post(route('production.plans.complete', $plan));

        $this->actingAs($this->user)->post(route('trading.orders.store'), [
            'server_id' => $this->server->id,
            'item_key' => 'c:'.$item->id,
            'lots' => 1,
            'lot_size' => 10,
            'lot_price' => 100000,
        ])->assertSessionHasNoErrors();

        $order = MarketOrder::firstOrFail();
        $this->assertSame(3 * 100 + 2 * 200 + 50, $order->unit_cost);
        $this->assertSame(0, StockLot::where('item_key', 'c:'.$item->id)->first()->quantity_remaining);
    }

    public function test_a_plan_is_only_marked_crafted_by_its_status(): void
    {
        $plan = ProductionPlan::factory()->create(['user_id' => $this->user->id, 'server_id' => $this->server->id, 'status' => 'crafted']);

        $this->actingAs($this->user)->post(route('production.plans.complete', $plan))->assertSessionHasErrors('plan');
    }
}
