<?php

namespace Tests\Unit\Purchases;

use App\Domain\Purchases\PlannedPurchase;
use App\Domain\Purchases\PurchasePlanner;
use App\Domain\Purchases\PurchaseSort;
use App\Domain\Purchases\SaleWatch;
use PHPUnit\Framework\TestCase;

class PurchasePlannerTest extends TestCase
{
    private function buy(int $id, string $name, ?int $priority, ?int $price, string $slot = 'Chapeau'): PlannedPurchase
    {
        return new PlannedPurchase($id, $name, 1, 'Stuff', 1, 'Iopix', $slot, $priority, $price);
    }

    private function sale(int $id, int $price, int $tax): SaleWatch
    {
        return new SaleWatch($id, "Vente $id", 1, 'Stuff', 'Iopix', $price, $tax, null);
    }

    /** @return list<string> */
    private function names(array $lines): array
    {
        return array_map(fn ($line) => $line->purchase->name, $lines);
    }

    public function test_suggested_order_is_priority_then_price_then_name_with_unset_values_last(): void
    {
        $plan = (new PurchasePlanner)->plan([
            $this->buy(1, 'Z sans priorité', null, 10),
            $this->buy(2, 'B cher', 1, 500),
            $this->buy(3, 'A pas cher', 1, 100),
            $this->buy(4, 'C moyenne', 2, 50),
            $this->buy(5, 'D sans prix', 1, null),
        ], []);

        $this->assertSame(['A pas cher', 'B cher', 'D sans prix', 'C moyenne', 'Z sans priorité'], $this->names($plan->lines));
    }

    public function test_cumulative_cost_and_affordability_follow_the_displayed_order(): void
    {
        $plan = (new PurchasePlanner)->plan([
            $this->buy(1, 'A', 1, 100),
            $this->buy(2, 'B', 1, 200),
            $this->buy(3, 'C', 2, 300),
        ], [], 350);

        $this->assertSame([100, 300, 600], array_map(fn ($l) => $l->cumulativeCost, $plan->lines));
        $this->assertSame([true, true, false], array_map(fn ($l) => $l->affordable, $plan->lines));
        $this->assertSame(600, $plan->indicators->estimatedCost);
        $this->assertSame(250, $plan->indicators->remainingToFund);
        $this->assertSame(-250, $plan->indicators->budgetLeft);
    }

    public function test_unpriced_lines_are_flagged_and_never_counted(): void
    {
        $plan = (new PurchasePlanner)->plan([$this->buy(1, 'A', 1, 100), $this->buy(2, 'B', 1, null)], [], 50);

        $this->assertSame(1, $plan->indicators->unpricedCount);
        $this->assertSame(100, $plan->indicators->estimatedCost);
        $this->assertTrue($plan->lines[1]->unpriced);
        $this->assertSame(100, $plan->lines[1]->cumulativeCost);
        $this->assertTrue($plan->lines[1]->affordable);
        $this->assertFalse($plan->lines[0]->affordable);
    }

    public function test_without_a_budget_only_costs_are_meaningful(): void
    {
        $plan = (new PurchasePlanner)->plan([$this->buy(1, 'A', 1, 100)], [$this->sale(9, 1000, 20)]);

        $this->assertNull($plan->indicators->budget);
        $this->assertNull($plan->indicators->remainingToFund);
        $this->assertNull($plan->indicators->remainingToFundAfterSales);
        $this->assertNull($plan->indicators->budgetLeft);
        $this->assertTrue($plan->lines[0]->affordable);
        $this->assertSame(100, $plan->indicators->estimatedCost);
        $this->assertSame(1000, $plan->indicators->theoreticalInflow);
    }

    public function test_inflow_is_the_listing_price_because_the_tax_is_already_paid(): void
    {
        $plan = (new PurchasePlanner)->plan(
            [$this->buy(1, 'A', 1, 1000)],
            [$this->sale(8, 120000, 2400), $this->sale(9, 300, 6)],
            100,
        );

        $this->assertSame(120300, $plan->indicators->theoreticalInflow);
        $this->assertSame(900, $plan->indicators->remainingToFund);
        $this->assertSame(0, $plan->indicators->remainingToFundAfterSales);
    }

    public function test_remaining_to_fund_is_zero_when_the_budget_covers_everything(): void
    {
        $plan = (new PurchasePlanner)->plan([$this->buy(1, 'A', 1, 100)], [], 500);

        $this->assertSame(0, $plan->indicators->remainingToFund);
        $this->assertSame(400, $plan->indicators->budgetLeft);
    }

    public function test_other_sorts(): void
    {
        $purchases = [
            $this->buy(1, 'Anneau', 3, 300, 'Anneau'),
            $this->buy(2, 'Cape', 1, 100, 'Cape'),
            $this->buy(3, 'Botte', 2, null, 'Bottes'),
        ];
        $planner = new PurchasePlanner;

        $this->assertSame(['Cape', 'Botte', 'Anneau'], $this->names($planner->plan($purchases, [], null, PurchaseSort::Priority)->lines));
        $this->assertSame(['Cape', 'Anneau', 'Botte'], $this->names($planner->plan($purchases, [], null, PurchaseSort::PriceAsc)->lines));
        $this->assertSame(['Anneau', 'Cape', 'Botte'], $this->names($planner->plan($purchases, [], null, PurchaseSort::PriceDesc)->lines));
        $this->assertSame(['Anneau', 'Botte', 'Cape'], $this->names($planner->plan($purchases, [], null, PurchaseSort::Slot)->lines));
    }
}
