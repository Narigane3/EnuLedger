<?php

namespace Tests\Unit\Production;

use App\Domain\Production\ArrayRecipeLookup;
use App\Domain\Production\LineInput;
use App\Domain\Production\PlanInput;
use App\Domain\Production\PriceBook;
use App\Domain\Production\PriceQuote;
use App\Domain\Production\PriceSource;
use App\Domain\Production\ProductionCostCalculator;
use App\Domain\Production\RecipeLine;
use App\Domain\Production\SupplyMode;
use PHPUnit\Framework\TestCase;

class ProductionCostCalculatorTest extends TestCase
{
    private function line(int $id, string $key, int $qty = 1, array $overrides = []): LineInput
    {
        return new LineInput(
            $id,
            $key,
            $overrides['name'] ?? $key,
            $qty,
            $overrides['source'] ?? PriceSource::Last,
            $overrides['mode'] ?? SupplyMode::Buy,
            $overrides['share'] ?? 0,
            $overrides['manual'] ?? null,
            $overrides['craft'] ?? false,
        );
    }

    /** @param list<LineInput> $lines */
    private function plan(array $lines, int $quantity = 1, int $tool = 0, int $travel = 0, bool $valueHarvested = false): PlanInput
    {
        return new PlanInput($quantity, $tool, $travel, $valueHarvested, $lines);
    }

    private function calc(PlanInput $plan, array $quotes = [], array $recipes = [])
    {
        return (new ProductionCostCalculator)->calculate($plan, new PriceBook($quotes), new ArrayRecipeLookup($recipes));
    }

    public function test_each_price_source_picks_its_own_figure(): void
    {
        $quotes = ['c:1' => new PriceQuote(last: 100, avg: 80, stockCost: 60, stockQuantity: 5)];

        $this->assertSame(100, $this->calc($this->plan([$this->line(1, 'c:1')]), $quotes)->unitCost);
        $this->assertSame(80, $this->calc($this->plan([$this->line(1, 'c:1', 1, ['source' => PriceSource::Avg])]), $quotes)->unitCost);
        $this->assertSame(60, $this->calc($this->plan([$this->line(1, 'c:1', 1, ['source' => PriceSource::Stock])]), $quotes)->unitCost);
        $this->assertSame(42, $this->calc($this->plan([$this->line(1, 'c:1', 1, ['source' => PriceSource::Manual, 'manual' => 42])]), $quotes)->unitCost);
    }

    public function test_the_cost_is_summed_over_quantities_per_unit(): void
    {
        $cost = $this->calc(
            $this->plan([$this->line(1, 'c:1', 3), $this->line(2, 'c:2', 2)]),
            ['c:1' => new PriceQuote(last: 100), 'c:2' => new PriceQuote(last: 50)],
        );

        $this->assertSame(400, $cost->materialsPerUnit);
        $this->assertSame(400, $cost->unitCost);
        $this->assertFalse($cost->incomplete);
    }

    public function test_annex_costs_are_spread_over_the_quantity(): void
    {
        $cost = $this->calc(
            $this->plan([$this->line(1, 'c:1', 2)], quantity: 4, tool: 3000, travel: 1000),
            ['c:1' => new PriceQuote(last: 100)],
        );

        $this->assertSame(200, $cost->materialsPerUnit);
        $this->assertSame(1000, $cost->annexPerUnit);
        $this->assertSame(1200, $cost->unitCost);
        $this->assertSame(200 * 4 + 4000, $cost->totalCost);
    }

    public function test_a_missing_price_is_flagged_never_counted_as_zero(): void
    {
        $cost = $this->calc(
            $this->plan([$this->line(1, 'c:1'), $this->line(2, 'c:2')]),
            ['c:1' => new PriceQuote(last: 100)],
        );

        $this->assertTrue($cost->incomplete);
        $this->assertSame(1, $cost->missingCount);
        $this->assertSame(100, $cost->materialsPerUnit);
        $this->assertTrue($cost->line(2)->priceMissing);
        $this->assertNull($cost->line(2)->costPerUnit);
        $this->assertNull($cost->line(2)->unitPrice);
    }

    public function test_a_source_without_data_counts_as_missing(): void
    {
        $quotes = ['c:1' => new PriceQuote(last: 100, avg: null, stockCost: 70, stockQuantity: 0)];

        $this->assertTrue($this->calc($this->plan([$this->line(1, 'c:1', 1, ['source' => PriceSource::Avg])]), $quotes)->incomplete);
        $this->assertTrue($this->calc($this->plan([$this->line(1, 'c:1', 1, ['source' => PriceSource::Stock])]), $quotes)->incomplete, 'an empty stock has no cost');
        $this->assertTrue($this->calc($this->plan([$this->line(1, 'c:1', 1, ['source' => PriceSource::Manual])]), $quotes)->incomplete);
    }

    public function test_harvested_ingredients_are_free_unless_valued_at_market_price(): void
    {
        $quotes = ['c:1' => new PriceQuote(last: 100)];
        $line = $this->line(1, 'c:1', 5, ['mode' => SupplyMode::Harvest]);

        $free = $this->calc($this->plan([$line]), $quotes);
        $valued = $this->calc($this->plan([$line], valueHarvested: true), $quotes);

        $this->assertSame(0, $free->unitCost);
        $this->assertSame(500, $valued->unitCost);
    }

    public function test_a_free_harvest_does_not_need_a_price(): void
    {
        $cost = $this->calc($this->plan([$this->line(1, 'c:9', 5, ['mode' => SupplyMode::Harvest])]));

        $this->assertFalse($cost->incomplete);
        $this->assertSame(0, $cost->unitCost);
    }

    public function test_a_valued_harvest_without_price_is_missing(): void
    {
        $cost = $this->calc($this->plan([$this->line(1, 'c:9', 5, ['mode' => SupplyMode::Harvest])], valueHarvested: true));

        $this->assertTrue($cost->incomplete);
    }

    public function test_mixed_supply_buys_only_the_non_harvested_share(): void
    {
        $quotes = ['c:1' => new PriceQuote(last: 100)];
        $line = $this->line(1, 'c:1', 10, ['mode' => SupplyMode::Mixed, 'share' => 40]);

        $this->assertSame(600, $this->calc($this->plan([$line]), $quotes)->unitCost);
        $this->assertSame(1000, $this->calc($this->plan([$line], valueHarvested: true), $quotes)->unitCost);
    }

    public function test_shopping_list_subtracts_the_stock(): void
    {
        $cost = $this->calc(
            $this->plan([$this->line(1, 'c:1', 3)], quantity: 10),
            ['c:1' => new PriceQuote(last: 100, stockCost: 90, stockQuantity: 12)],
        );

        $line = $cost->line(1);
        $this->assertSame(30, $line->totalQuantity);
        $this->assertSame(12, $line->stockQuantity);
        $this->assertSame(18, $line->toBuy);
        $this->assertSame(1800, $line->toBuyCost);
        $this->assertSame(1800, $cost->toBuyCost);
    }

    public function test_shopping_list_never_goes_negative_and_skips_harvested_units(): void
    {
        $quotes = ['c:1' => new PriceQuote(last: 100, stockCost: 90, stockQuantity: 500), 'c:2' => new PriceQuote(last: 10)];
        $cost = $this->calc(
            $this->plan([$this->line(1, 'c:1', 3), $this->line(2, 'c:2', 10, ['mode' => SupplyMode::Mixed, 'share' => 50])], quantity: 2),
            $quotes,
        );

        $this->assertSame(0, $cost->line(1)->toBuy);
        $this->assertSame(10, $cost->line(2)->toBuy, '20 needed, half harvested');
    }

    public function test_an_intermediate_product_is_crafted_from_its_own_recipe(): void
    {
        $recipes = ['c:5' => [new RecipeLine('c:10', 'Fer', 2), new RecipeLine('c:11', 'Bois', 1)]];
        $quotes = ['c:10' => new PriceQuote(last: 100), 'c:11' => new PriceQuote(last: 50), 'c:5' => new PriceQuote(last: 999)];

        $cost = $this->calc($this->plan([$this->line(1, 'c:5', 3, ['craft' => true])]), $quotes, $recipes);

        $this->assertSame(250, $cost->line(1)->unitPrice, 'crafting beats the market price when requested');
        $this->assertSame(750, $cost->unitCost);
        $this->assertTrue($cost->line(1)->crafted);
        $this->assertSame(0, $cost->line(1)->toBuy);
    }

    public function test_an_intermediate_without_a_recipe_falls_back_to_the_market(): void
    {
        $cost = $this->calc($this->plan([$this->line(1, 'c:5', 1, ['craft' => true])]), ['c:5' => new PriceQuote(last: 300)]);

        $this->assertSame(300, $cost->unitCost);
        $this->assertFalse($cost->line(1)->crafted);
    }

    public function test_an_intermediate_with_an_unpriced_ingredient_is_incomplete(): void
    {
        $recipes = ['c:5' => [new RecipeLine('c:10', 'Fer', 2), new RecipeLine('c:11', 'Bois', 1)]];

        $cost = $this->calc($this->plan([$this->line(1, 'c:5', 1, ['craft' => true])]), ['c:10' => new PriceQuote(last: 100)], $recipes);

        $this->assertTrue($cost->incomplete);
        $this->assertNull($cost->line(1)->unitPrice);
    }

    public function test_nested_intermediates_are_crafted_down_to_three_levels(): void
    {
        $recipes = [
            'c:1' => [new RecipeLine('c:2', 'A', 1)],
            'c:2' => [new RecipeLine('c:3', 'B', 2)],
            'c:3' => [new RecipeLine('c:4', 'C', 3)],
            'c:4' => [new RecipeLine('c:5', 'D', 1)],
        ];

        // c:4 (priced) is the base: c:3 needs 3 of it, c:2 needs 2 c:3, c:1 needs 1 c:2.
        $cost = $this->calc($this->plan([$this->line(1, 'c:1', 1, ['craft' => true])]), ['c:4' => new PriceQuote(last: 10)], $recipes);

        $this->assertFalse($cost->incomplete);
        $this->assertSame(60, $cost->unitCost);

        // One more level would be needed (c:5 unpriced and unreachable): depth is capped, so it stays incomplete.
        $deeper = $this->calc($this->plan([$this->line(1, 'c:1', 1, ['craft' => true])]), ['c:5' => new PriceQuote(last: 10)], $recipes);
        $this->assertTrue($deeper->incomplete);
    }

    public function test_recipe_cycles_do_not_loop_forever(): void
    {
        $recipes = [
            'c:1' => [new RecipeLine('c:2', 'A', 1)],
            'c:2' => [new RecipeLine('c:1', 'B', 1)],
        ];

        $cost = $this->calc($this->plan([$this->line(1, 'c:1', 1, ['craft' => true])]), [], $recipes);

        $this->assertTrue($cost->incomplete);
    }

    public function test_a_quantity_below_one_is_treated_as_one(): void
    {
        $cost = $this->calc($this->plan([$this->line(1, 'c:1')], quantity: 0, tool: 500), ['c:1' => new PriceQuote(last: 100)]);

        $this->assertSame(600, $cost->unitCost);
    }
}
