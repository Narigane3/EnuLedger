<?php

namespace Tests\Feature\Economy;

use App\Models\CatalogItem;
use App\Models\ProductionPlan;
use App\Models\UserSetting;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Production\ProductionTestCase;

class PlanProfitabilityTest extends ProductionTestCase
{
    /** @return array{0: CatalogItem, 1: ProductionPlan} a plan whose unit cost is 750 (3 Blé at 100, 2 Fer at 200, 1 consumable at 50) */
    private function pricedPlan(int $quantity = 1): array
    {
        $item = $this->craftable();
        $plan = $this->plan($item, $quantity);
        $this->priceEverything($plan);

        return [$item, $plan];
    }

    private function show(ProductionPlan $plan): Assert
    {
        $assert = null;
        $this->actingAs($this->user)->get(route('production.plans.show', $plan))->assertOk()
            ->assertInertia(function (Assert $page) use (&$assert) {
                $assert = $page;
            });

        return $assert;
    }

    public function test_the_profitability_is_null_without_an_expected_sale_price(): void
    {
        [, $plan] = $this->pricedPlan();

        $this->actingAs($this->user)->get(route('production.plans.show', $plan))
            ->assertInertia(fn (Assert $page) => $page->where('profitability', null));
    }

    public function test_an_observed_sale_price_gives_the_indicators(): void
    {
        [$item, $plan] = $this->pricedPlan(5);
        $this->observe('c:'.$item->id, 1500);
        $this->actingAs($this->user)->patch(route('production.plans.update', $plan), ['minutes' => 120])->assertSessionHasNoErrors();

        $this->actingAs($this->user)->get(route('production.plans.show', $plan))
            ->assertInertia(fn (Assert $page) => $page
                ->where('profitability.expectedUnitPrice', 1500)
                ->where('profitability.expectedPriceSource', 'observation')
                ->where('profitability.taxRate', 2)
                ->where('profitability.taxPerUnit', 30)
                ->where('profitability.netRevenuePerUnit', 1470)
                ->where('profitability.unitCost', 750)
                ->where('profitability.marginPerUnit', 720)
                ->where('profitability.marginTotal', 3600)
                ->where('profitability.marginPercent', 96)
                ->where('profitability.marginPerHour', 1800)
                ->where('profitability.breakEvenPrice', 765)
                ->where('profitability.verdict', 'profitable')
                ->where('profitability.thresholds', ['green' => 10, 'amber' => 0])
                ->where('profitability.sensitivity.pricePlus10', 867)    // 1650 - 33 - 750
                ->where('profitability.sensitivity.priceMinus10', 573)   // 1350 - 27 - 750
                ->where('profitability.sensitivity.costPlus10', 645)     // 1470 - 825
                ->where('profitability.sensitivity.costMinus10', 795)    // 1470 - 675
                ->where('profitability.incomplete', false));
    }

    public function test_a_manual_expected_price_wins_and_is_labelled(): void
    {
        [$item, $plan] = $this->pricedPlan();
        $this->observe('c:'.$item->id, 1500);
        $this->actingAs($this->user)->patch(route('production.plans.update', $plan), ['expected_unit_price' => '2k'])->assertSessionHasNoErrors();

        $this->actingAs($this->user)->get(route('production.plans.show', $plan))
            ->assertInertia(fn (Assert $page) => $page
                ->where('profitability.expectedUnitPrice', 2000)
                ->where('profitability.expectedPriceSource', 'manual'));
    }

    public function test_the_user_thresholds_and_tax_rate_drive_the_verdict(): void
    {
        [$item, $plan] = $this->pricedPlan();
        $this->observe('c:'.$item->id, 1500);
        UserSetting::create(['user_id' => $this->user->id, 'hdv_tax_rate' => 0, 'profit_green_percent' => 120, 'profit_amber_percent' => 50, 'price_stale_days' => 14]);

        // price 1500, no tax, cost 750: +100 % => between amber (50) and green (120)
        $this->actingAs($this->user)->get(route('production.plans.show', $plan))
            ->assertInertia(fn (Assert $page) => $page
                ->where('profitability.taxPerUnit', 0)
                ->where('profitability.marginPercent', 100)
                ->where('profitability.verdict', 'borderline')
                ->where('profitability.thresholds', ['green' => 120, 'amber' => 50]));
    }

    public function test_an_incomplete_cost_has_no_verdict(): void
    {
        $item = $this->craftable();
        $plan = $this->plan($item);
        $this->observe('c:'.$item->id, 1500);

        $this->actingAs($this->user)->get(route('production.plans.show', $plan))
            ->assertInertia(fn (Assert $page) => $page
                ->where('profitability.verdict', 'unknown')
                ->where('profitability.incomplete', true));
    }

    public function test_a_loss_is_flagged(): void
    {
        [$item, $plan] = $this->pricedPlan();
        $this->observe('c:'.$item->id, 700);

        $this->actingAs($this->user)->get(route('production.plans.show', $plan))
            ->assertInertia(fn (Assert $page) => $page
                ->where('profitability.marginPerUnit', -64) // 700 - 14 - 750
                ->where('profitability.verdict', 'loss'));
    }

    public function test_lines_carry_the_observation_date_and_a_stale_flag(): void
    {
        $item = $this->craftable();
        $plan = $this->plan($item);
        $ble = 'c:'.CatalogItem::where('ankama_id', 1001)->value('id');
        $fer = 'c:'.CatalogItem::where('ankama_id', 1002)->value('id');
        $this->observe($ble, 100, at: now()->subDays(20));
        $this->observe($fer, 200, at: now()->subDays(2));
        $consumable = $plan->lines()->where('ingredient_subtype', 'consumables')->firstOrFail();
        $this->actingAs($this->user)->patch(route('production.plans.lines.update', [$plan, $consumable]), ['manual_unit_price' => '50']);

        $this->actingAs($this->user)->get(route('production.plans.show', $plan))
            ->assertInertia(fn (Assert $page) => $page
                ->where('lines.0.ingredientName', 'Blé')
                ->where('lines.0.priceStale', true)
                ->whereType('lines.0.observedAt', 'string')
                ->where('lines.1.ingredientName', 'Fer')
                ->where('lines.1.priceStale', false)
                ->whereType('lines.1.observedAt', 'string')
                ->where('lines.2.observedAt', null)   // manual price: no observation behind it
                ->where('lines.2.priceStale', false));
    }

    public function test_the_stale_delay_is_a_user_setting(): void
    {
        $item = $this->craftable();
        $plan = $this->plan($item);
        $this->observe('c:'.CatalogItem::where('ankama_id', 1001)->value('id'), 100, at: now()->subDays(5));

        $this->actingAs($this->user)->get(route('production.plans.show', $plan))
            ->assertInertia(fn (Assert $page) => $page->where('lines.0.priceStale', false));

        UserSetting::create(['user_id' => $this->user->id, 'hdv_tax_rate' => 2, 'profit_green_percent' => 10, 'profit_amber_percent' => 0, 'price_stale_days' => 3]);

        $this->actingAs($this->user)->get(route('production.plans.show', $plan))
            ->assertInertia(fn (Assert $page) => $page->where('lines.0.priceStale', true));
    }

    public function test_the_stock_source_uses_the_date_of_the_latest_stock_lot(): void
    {
        $item = $this->craftable();
        $plan = $this->plan($item);
        $ble = CatalogItem::where('ankama_id', 1001)->firstOrFail();
        $this->stock('c:'.$ble->id, 10, 80, at: now()->subDays(30));
        $line = $plan->lines()->where('ingredient_catalog_item_id', $ble->id)->firstOrFail();
        $this->actingAs($this->user)->patch(route('production.plans.lines.update', [$plan, $line]), ['price_source' => 'stock'])->assertSessionHasNoErrors();

        $this->actingAs($this->user)->get(route('production.plans.show', $plan))
            ->assertInertia(fn (Assert $page) => $page
                ->where('lines.0.unitPrice', 80)
                ->where('lines.0.priceStale', true)
                ->whereType('lines.0.observedAt', 'string'));
    }

    public function test_the_plan_list_shows_a_verdict_per_plan(): void
    {
        [$item] = $this->pricedPlan();
        $this->observe('c:'.$item->id, 1500);
        $other = $this->craftable('Sans prix', 'Anneau', ['ankama_id' => 777001]);
        $this->plan($other);

        $this->actingAs($this->user)->get(route('production.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('plans', 2)
                ->where('plans.0.verdict', 'unknown')    // newest first: no sale price, incomplete cost
                ->where('plans.1.verdict', 'profitable'));
    }

    public function test_the_plan_page_keeps_a_constant_query_count_as_lines_grow(): void
    {
        [, $plan] = $this->pricedPlan();
        $count = function () use ($plan): int {
            \DB::flushQueryLog();
            \DB::enableQueryLog();
            $this->actingAs($this->user)->get(route('production.plans.show', $plan))->assertOk();

            return count(\DB::getQueryLog());
        };

        $count(); // warm-up (roles of the shared props)
        $few = $count();

        foreach ([2001, 2002, 2003, 2004] as $id) {
            $resource = $this->resource($id, "Ressource $id");
            $plan->lines()->create([
                'ingredient_ankama_id' => $id, 'ingredient_subtype' => 'resources', 'ingredient_catalog_item_id' => $resource->id,
                'name' => $resource->name, 'quantity_per_unit' => 1,
            ]);
        }

        $this->assertSame($few, $count());
    }
}
