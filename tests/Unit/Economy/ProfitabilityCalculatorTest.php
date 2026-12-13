<?php

namespace Tests\Unit\Economy;

use App\Domain\Economy\HdvTax;
use App\Domain\Economy\Profitability;
use App\Domain\Economy\ProfitabilityCalculator;
use App\Domain\Economy\ProfitabilityThresholds;
use App\Domain\Economy\Verdict;
use PHPUnit\Framework\TestCase;

class ProfitabilityCalculatorTest extends TestCase
{
    private function calc(int $cost, int $price, float $rate = 2.0, ?ProfitabilityThresholds $thresholds = null, int $quantity = 1, ?int $minutes = null, bool $incomplete = false): Profitability
    {
        return (new ProfitabilityCalculator)->calculate($cost, $price, $rate, $thresholds ?? new ProfitabilityThresholds, $quantity, $minutes, $incomplete);
    }

    public function test_the_margin_is_the_price_minus_the_tax_minus_the_cost(): void
    {
        $result = $this->calc(600, 1000);

        $this->assertSame(20, $result->taxPerUnit);
        $this->assertSame(980, $result->netRevenuePerUnit);
        $this->assertSame(380, $result->marginPerUnit);
        $this->assertSame(380, $result->marginTotal);
        $this->assertSame(63.33, $result->marginPercent);
        $this->assertSame(Verdict::Profitable, $result->verdict);
    }

    public function test_the_tax_is_rounded_half_up_like_the_stuff_listings(): void
    {
        $this->assertSame(3, $this->calc(0, 125)->taxPerUnit); // 2 % of 125 = 2.5 -> 3
        $this->assertSame(HdvTax::compute(125, 2.0), $this->calc(0, 125)->taxPerUnit);
        $this->assertSame(0, $this->calc(10, 1000, 0.0)->taxPerUnit);
        $this->assertSame(25, $this->calc(10, 1000, 2.5)->taxPerUnit);
        $this->assertSame(1_960_000_000, $this->calc(0, 98_000_000_000, 2.0)->taxPerUnit);
    }

    public function test_the_break_even_price_pays_exactly_for_the_cost(): void
    {
        $calculator = new ProfitabilityCalculator;

        foreach ([[600, 2.0], [1, 2.0], [999_999, 2.0], [750, 5.5], [10_000, 0.0], [333, 12.5]] as [$cost, $rate]) {
            $price = $calculator->breakEvenPrice($cost, $rate);

            $this->assertGreaterThanOrEqual($cost, $price - HdvTax::compute($price, $rate), "price $price must cover the cost $cost at $rate %");
            $this->assertLessThan($cost, ($price - 1) - HdvTax::compute($price - 1, $rate), 'price '.($price - 1)." must not cover the cost $cost at $rate %");
        }

        $this->assertSame(612, $calculator->breakEvenPrice(600, 2.0));
        $this->assertSame(0, $calculator->breakEvenPrice(0, 2.0));
        $this->assertNull($calculator->breakEvenPrice(500, 100.0), 'a 100 % tax can never be paid back');
        $this->assertSame(612, $this->calc(600, 1000)->breakEvenPrice);
    }

    public function test_the_sensitivity_moves_the_price_and_the_cost_by_ten_percent(): void
    {
        $result = $this->calc(600, 1000);

        $this->assertSame(478, $result->pricePlus10);  // 1100 - 22 - 600
        $this->assertSame(282, $result->priceMinus10); // 900 - 18 - 600
        $this->assertSame(320, $result->costPlus10);   // 980 - 660
        $this->assertSame(440, $result->costMinus10);  // 980 - 540
    }

    public function test_the_verdict_follows_the_thresholds(): void
    {
        $thresholds = new ProfitabilityThresholds(10, 0);

        $this->assertSame(Verdict::Profitable, $this->calc(600, 1000, thresholds: $thresholds)->verdict);
        $this->assertSame(Verdict::Borderline, $this->calc(975, 1000, thresholds: $thresholds)->verdict); // +0.51 %
        $this->assertSame(Verdict::Loss, $this->calc(1000, 1000, thresholds: $thresholds)->verdict);      // -2 %
        $this->assertSame(Verdict::Borderline, $this->calc(980, 1000, thresholds: $thresholds)->verdict); // exactly 0 %

        $strict = new ProfitabilityThresholds(100, 50);
        $this->assertSame(Verdict::Borderline, $this->calc(600, 1000, thresholds: $strict)->verdict); // 63 % is between 50 and 100
        $this->assertSame(Verdict::Loss, $this->calc(900, 1000, thresholds: $strict)->verdict);       // 8.9 % < 50
    }

    public function test_an_incomplete_cost_never_gets_a_verdict(): void
    {
        $result = $this->calc(600, 1000, incomplete: true);

        $this->assertSame(Verdict::Unknown, $result->verdict);
        $this->assertTrue($result->incomplete);
    }

    public function test_a_free_product_is_judged_on_the_sign_of_the_margin(): void
    {
        $free = $this->calc(0, 1000);

        $this->assertNull($free->marginPercent);
        $this->assertSame(Verdict::Profitable, $free->verdict);
        $this->assertSame(Verdict::Borderline, $this->calc(0, 0)->verdict);
    }

    public function test_the_margin_per_hour_needs_the_time_and_uses_the_whole_batch(): void
    {
        $this->assertNull($this->calc(600, 1000, quantity: 5)->marginPerHour);
        $this->assertNull($this->calc(600, 1000, quantity: 5, minutes: 0)->marginPerHour);

        $result = $this->calc(600, 1000, quantity: 5, minutes: 120);

        $this->assertSame(1900, $result->marginTotal);   // 380 x 5
        $this->assertSame(950, $result->marginPerHour);  // over 2 hours
    }

    public function test_the_array_has_the_shape_the_frontend_reads(): void
    {
        $array = $this->calc(600, 1000)->toArray();

        $this->assertSame(
            ['expectedUnitPrice', 'taxRate', 'taxPerUnit', 'netRevenuePerUnit', 'unitCost', 'marginPerUnit', 'marginTotal', 'marginPercent', 'marginPerHour', 'breakEvenPrice', 'verdict', 'thresholds', 'sensitivity', 'incomplete'],
            array_keys($array),
        );
        $this->assertSame(['green' => 10, 'amber' => 0], $array['thresholds']);
        $this->assertSame(['pricePlus10', 'priceMinus10', 'costPlus10', 'costMinus10'], array_keys($array['sensitivity']));
        $this->assertSame('profitable', $array['verdict']);
    }
}
