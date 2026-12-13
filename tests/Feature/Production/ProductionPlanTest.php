<?php

namespace Tests\Feature\Production;

use App\Models\CatalogItem;
use App\Models\ProductionPlan;
use App\Models\ProductionPlanLine;
use App\Models\Server;
use App\Models\StockLot;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

class ProductionPlanTest extends ProductionTestCase
{
    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('production.index'))->assertRedirect(route('login'));
        $this->get(route('production.recipes.index'))->assertRedirect(route('login'));
        $this->post(route('production.plans.store'), [])->assertRedirect(route('login'));
    }

    public function test_creating_a_plan_generates_the_lines_from_the_recipe(): void
    {
        $item = $this->craftable();

        $plan = $this->plan($item, 5);

        $this->assertSame(5, $plan->quantity);
        $this->assertSame('planned', $plan->status);
        $lines = $plan->lines()->orderBy('id')->get();
        $this->assertCount(3, $lines);
        $this->assertSame(['Blé', 'Fer', 'Ingrédient #9999'], $lines->pluck('name')->all());
        $this->assertSame([3, 2, 1], $lines->pluck('quantity_per_unit')->all());
        $this->assertSame(['last', 'last', 'manual'], $lines->pluck('price_source')->all(), 'consumables are not in the catalogue: their price is typed');
        $this->assertSame(CatalogItem::where('ankama_id', 1001)->value('id'), $lines[0]->ingredient_catalog_item_id);
        $this->assertNull($lines[2]->ingredient_catalog_item_id);
    }

    public function test_creating_a_plan_redirects_to_it_and_defaults_the_quantity(): void
    {
        $item = $this->craftable();

        $this->actingAs($this->user)
            ->post(route('production.plans.store'), ['catalog_item_id' => $item->id, 'server_id' => $this->server->id])
            ->assertRedirect(route('production.plans.show', ProductionPlan::query()->firstOrFail()));

        $this->assertSame(1, ProductionPlan::query()->firstOrFail()->quantity);
    }

    public function test_an_item_without_a_recipe_cannot_be_planned(): void
    {
        $noRecipe = $this->craftable('Sans recette', overrides: ['recipe' => null]);
        $resource = $this->resource(5000, 'Ressource');

        foreach ([$noRecipe, $resource] as $item) {
            $this->actingAs($this->user)
                ->post(route('production.plans.store'), ['catalog_item_id' => $item->id, 'server_id' => $this->server->id])
                ->assertSessionHasErrors('catalog_item_id');
        }

        $this->assertSame(0, ProductionPlan::count());
    }

    public function test_validation_of_the_creation_request(): void
    {
        $this->actingAs($this->user)
            ->post(route('production.plans.store'), ['catalog_item_id' => 99999, 'server_id' => 99999, 'quantity' => 0])
            ->assertSessionHasErrors(['catalog_item_id', 'server_id', 'quantity']);
    }

    public function test_the_plan_page_exposes_the_contract(): void
    {
        $item = $this->craftable();
        $plan = $this->plan($item, 2);

        $this->actingAs($this->user)->get(route('production.plans.show', $plan))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('production/plan')
                ->where('plan.id', $plan->id)
                ->where('plan.status', 'planned')
                ->where('plan.quantity', 2)
                ->where('plan.serverName', $this->server->name)
                ->where('plan.item.name', 'Anneau du Test')
                ->where('plan.item.profession', 'Bijoutier')
                ->where('plan.valueHarvested', false)
                ->has('lines', 3)
                ->where('lines.0.ingredientName', 'Blé')
                ->where('lines.0.quantityPerUnit', 3)
                ->where('lines.0.totalQuantity', 6)
                ->where('lines.0.priceSource', 'last')
                ->where('lines.0.supplyMode', 'buy')
                ->where('lines.0.priceMissing', true)
                ->where('lines.0.unitPrice', null)
                ->where('lines.2.subtype', 'consumables')
                ->where('lines.2.imageUrl', null)
                ->where('cost.incomplete', true)
                ->where('cost.missingCount', 3)
                ->where('cost.expectedUnitPrice', null)
                ->where('cost.expectedPriceSource', null)
                ->has('servers'));
    }

    public function test_prices_come_from_the_latest_observation_the_average_and_the_stock(): void
    {
        $item = $this->craftable(withConsumable: false);
        $plan = $this->plan($item);
        $ble = 'c:'.CatalogItem::where('ankama_id', 1001)->value('id');
        $fer = 'c:'.CatalogItem::where('ankama_id', 1002)->value('id');

        $this->observe($ble, 60, at: now()->subDays(10));
        $this->observe($ble, 100, at: now()->subDays(5));
        $this->observe($ble, 140, at: now()->subDay());
        $this->observe($fer, 80, at: now()->subDays(60)); // too old for the 30-day average
        $this->observe($fer, 80, at: now()->subDays(40));
        $this->stock($fer, 10, 50);
        $this->stock($fer, 10, 70);

        $page = fn () => $this->actingAs($this->user)->get(route('production.plans.show', $plan))->viewData('page')['props'];

        $props = $page();
        $this->assertSame(140, $props['lines'][0]['unitPrice'], 'latest observation');
        $this->assertSame(3 * 140 + 2 * 80, $props['cost']['unitCost']);

        $line = $plan->lines()->orderBy('id')->get();
        $this->actingAs($this->user)->patch(route('production.plans.lines.update', [$plan, $line[0]]), ['price_source' => 'avg']);
        $this->assertSame(100, $page()['lines'][0]['unitPrice'], 'average of the last 30 days: (100 + 140 + 60) / 3');

        $this->actingAs($this->user)->patch(route('production.plans.lines.update', [$plan, $line[1]]), ['price_source' => 'stock']);
        $props = $page();
        $this->assertSame(60, $props['lines'][1]['unitPrice'], 'weighted average cost of the stock');
        $this->assertSame(20, $props['lines'][1]['stockQuantity']);
    }

    public function test_observations_of_another_server_or_user_are_ignored(): void
    {
        $item = $this->craftable(withConsumable: false);
        $plan = $this->plan($item);
        $ble = 'c:'.CatalogItem::where('ankama_id', 1001)->value('id');
        $otherServer = Server::factory()->create();

        $this->observe($ble, 999, server: $otherServer);
        $this->observe($ble, 888, user: User::factory()->create());

        $this->actingAs($this->user)->get(route('production.plans.show', $plan))
            ->assertInertia(fn (Assert $page) => $page->where('lines.0.unitPrice', null)->where('lines.0.priceMissing', true));
    }

    public function test_the_expected_price_is_manual_first_then_the_latest_observation(): void
    {
        $item = $this->craftable();
        $plan = $this->plan($item);
        $this->observe('c:'.$item->id, 5000);

        $this->actingAs($this->user)->get(route('production.plans.show', $plan))
            ->assertInertia(fn (Assert $page) => $page->where('cost.expectedUnitPrice', 5000)->where('cost.expectedPriceSource', 'observation'));

        $this->actingAs($this->user)->patch(route('production.plans.update', $plan), ['expected_unit_price' => '7k'])->assertSessionHasNoErrors();

        $this->actingAs($this->user)->get(route('production.plans.show', $plan))
            ->assertInertia(fn (Assert $page) => $page->where('cost.expectedUnitPrice', 7000)->where('cost.expectedPriceSource', 'manual'));
    }

    public function test_line_updates_are_validated_and_parse_kamas(): void
    {
        $plan = $this->plan($this->craftable());
        $line = $plan->lines()->orderBy('id')->firstOrFail();
        $url = route('production.plans.lines.update', [$plan, $line]);

        $this->actingAs($this->user)->patch($url, ['supply_mode' => 'steal', 'price_source' => 'psychic', 'harvested_share' => 101])
            ->assertSessionHasErrors(['supply_mode', 'price_source', 'harvested_share']);

        $this->actingAs($this->user)->patch($url, ['price_source' => 'manual', 'manual_unit_price' => '1,2m', 'supply_mode' => 'mixed', 'harvested_share' => 40, 'craft_intermediate' => true])
            ->assertSessionHasNoErrors();

        $line->refresh();
        $this->assertSame('manual', $line->price_source);
        $this->assertSame(1200000, $line->manual_unit_price);
        $this->assertSame('mixed', $line->supply_mode);
        $this->assertSame(40, $line->harvested_share);
        $this->assertTrue($line->craft_intermediate);
    }

    public function test_a_line_of_another_plan_is_not_found(): void
    {
        $plan = $this->plan($this->craftable());
        $other = $this->plan($this->craftable('Autre', 'Cape'));
        $foreignLine = $other->lines()->firstOrFail();

        $this->actingAs($this->user)->patch(route('production.plans.lines.update', [$plan, $foreignLine]), ['supply_mode' => 'harvest'])->assertNotFound();
    }

    public function test_plan_settings_can_be_updated_with_kamas_strings(): void
    {
        $plan = $this->plan($this->craftable());

        $this->actingAs($this->user)->patch(route('production.plans.update', $plan), [
            'quantity' => 12, 'tool_cost' => '90k', 'travel_cost' => '1 500 K', 'minutes' => 45, 'value_harvested' => true, 'notes' => 'Lot du soir',
        ])->assertSessionHasNoErrors();

        $plan->refresh();
        $this->assertSame(12, $plan->quantity);
        $this->assertSame(90000, $plan->tool_cost);
        $this->assertSame(1500, $plan->travel_cost);
        $this->assertSame(45, $plan->minutes);
        $this->assertTrue($plan->value_harvested);
        $this->assertSame('Lot du soir', $plan->notes);
    }

    public function test_plan_update_validation_and_null_annex_costs(): void
    {
        $plan = $this->plan($this->craftable());

        $this->actingAs($this->user)->patch(route('production.plans.update', $plan), ['quantity' => 0, 'server_id' => 99999, 'tool_cost' => 'abc'])
            ->assertSessionHasErrors(['quantity', 'server_id', 'tool_cost']);

        $plan->update(['tool_cost' => 500]);
        $this->actingAs($this->user)->patch(route('production.plans.update', $plan), ['tool_cost' => ''])->assertSessionHasNoErrors();
        $this->assertSame(0, $plan->fresh()->tool_cost);
    }

    public function test_changing_the_server_switches_the_prices(): void
    {
        $plan = $this->plan($this->craftable(withConsumable: false));
        $ble = 'c:'.CatalogItem::where('ankama_id', 1001)->value('id');
        $other = Server::factory()->create();
        $this->observe($ble, 100);
        $this->observe($ble, 300, server: $other);

        $this->actingAs($this->user)->get(route('production.plans.show', $plan))->assertInertia(fn (Assert $p) => $p->where('lines.0.unitPrice', 100));

        $this->actingAs($this->user)->patch(route('production.plans.update', $plan), ['server_id' => $other->id]);

        $this->actingAs($this->user)->get(route('production.plans.show', $plan))->assertInertia(fn (Assert $p) => $p->where('lines.0.unitPrice', 300)->where('plan.serverId', $other->id));
    }

    public function test_the_index_lists_the_plans_with_their_unit_cost(): void
    {
        $item = $this->craftable();
        $complete = $this->plan($item, 3);
        $this->priceEverything($complete);
        $incomplete = $this->plan($this->craftable('Cape du Test', 'Cape'));
        $other = $this->plan($this->craftable('Chez un autre', 'Cape'), user: User::factory()->create());

        $this->actingAs($this->user)->get(route('production.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('production/index')
                ->has('plans', 2)
                ->where('plans.1.id', $complete->id)
                ->where('plans.1.name', 'Anneau du Test')
                ->where('plans.1.quantity', 3)
                ->where('plans.1.unitCost', 3 * 100 + 2 * 200 + 50)
                ->where('plans.1.incomplete', false)
                ->where('plans.1.status', 'planned')
                ->where('plans.1.serverName', $this->server->name)
                ->where('plans.0.id', $incomplete->id)
                ->where('plans.0.unitCost', null)
                ->where('plans.0.incomplete', true)
                ->has('professions')
                ->has('servers'));

        $this->assertNotContains($other->id, collect($this->actingAs($this->user)->get(route('production.index'))->viewData('page')['props']['plans'])->pluck('id')->all());
    }

    public function test_a_plan_can_be_deleted_by_its_owner_only(): void
    {
        $plan = $this->plan($this->craftable());
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->delete(route('production.plans.destroy', $plan))->assertForbidden();
        $this->assertSame(1, ProductionPlan::count());

        $this->actingAs($this->user)->delete(route('production.plans.destroy', $plan))->assertRedirect(route('production.index'));
        $this->assertSame(0, ProductionPlan::count());
        $this->assertSame(0, ProductionPlanLine::count());
    }

    public function test_other_users_cannot_read_or_change_a_plan(): void
    {
        $plan = $this->plan($this->craftable());
        $line = $plan->lines()->firstOrFail();
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get(route('production.plans.show', $plan))->assertForbidden();
        $this->actingAs($intruder)->patch(route('production.plans.update', $plan), ['quantity' => 9])->assertForbidden();
        $this->actingAs($intruder)->patch(route('production.plans.lines.update', [$plan, $line]), ['supply_mode' => 'harvest'])->assertForbidden();
        $this->actingAs($intruder)->post(route('production.plans.complete', $plan))->assertForbidden();

        $this->assertSame(1, $plan->fresh()->quantity);
        $this->assertSame('buy', $line->fresh()->supply_mode);
    }

    public function test_the_plan_page_query_count_does_not_grow_with_the_number_of_lines(): void
    {
        $item = $this->craftable();
        $plan = $this->plan($item);
        $count = function () use ($plan): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($this->user)->get(route('production.plans.show', $plan))->assertOk();

            return count(DB::getQueryLog());
        };

        $count(); // warm-up: the first request also loads the user's roles (shared isAdmin prop) once
        $few = $count();

        foreach (range(1, 12) as $i) {
            $ingredient = $this->resource(2000 + $i, "Ressource $i");
            ProductionPlanLine::factory()->create([
                'production_plan_id' => $plan->id,
                'ingredient_ankama_id' => $ingredient->ankama_id,
                'ingredient_catalog_item_id' => $ingredient->id,
                'name' => $ingredient->name,
            ]);
            $this->observe('c:'.$ingredient->id, 10 * $i);
            $this->stock('c:'.$ingredient->id, 5, 8);
        }

        $this->assertSame($few, $count());
        $this->assertSame(15, $plan->lines()->count());
    }

    public function test_stock_lots_exist_only_for_the_owner(): void
    {
        // Guards the price book: another user's stock must never feed my "stock" price source.
        $item = $this->craftable(withConsumable: false);
        $plan = $this->plan($item);
        $ble = 'c:'.CatalogItem::where('ankama_id', 1001)->value('id');
        $this->stock($ble, 50, 10, user: User::factory()->create());
        $line = $plan->lines()->orderBy('id')->firstOrFail();
        $this->actingAs($this->user)->patch(route('production.plans.lines.update', [$plan, $line]), ['price_source' => 'stock']);

        $this->actingAs($this->user)->get(route('production.plans.show', $plan))
            ->assertInertia(fn (Assert $p) => $p->where('lines.0.unitPrice', null)->where('lines.0.stockQuantity', 0));
        $this->assertSame(1, StockLot::count());
    }
}
