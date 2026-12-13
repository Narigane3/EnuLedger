<?php

namespace Tests\Unit\Economy;

use App\Domain\Economy\HdvTax;
use PHPUnit\Framework\TestCase;

class HdvTaxTest extends TestCase
{
    public function test_default_rate_is_two_percent(): void
    {
        $this->assertSame(2.0, HdvTax::DEFAULT_RATE);
    }

    public function test_two_percent_tax(): void
    {
        $this->assertSame(2400, HdvTax::compute(120000, 2.0));
        $this->assertSame(2200, HdvTax::compute(110000, 2.0));
    }

    public function test_zero_rate_and_zero_price_cost_nothing(): void
    {
        $this->assertSame(0, HdvTax::compute(120000, 0.0));
        $this->assertSame(0, HdvTax::compute(0, 2.0));
    }

    public function test_fractional_rate(): void
    {
        $this->assertSame(3000, HdvTax::compute(120000, 2.5));
    }

    public function test_rounding_is_half_up(): void
    {
        $this->assertSame(3, HdvTax::compute(125, 2.0)); // 2.5
        $this->assertSame(2, HdvTax::compute(124, 2.0)); // 2.48
        $this->assertSame(1, HdvTax::compute(50, 2.0));  // 1.0
        $this->assertSame(1, HdvTax::compute(25, 2.0));  // 0.5
    }

    public function test_large_amounts_stay_exact(): void
    {
        $this->assertSame(199_999_999, HdvTax::compute(9_999_999_950, 2.0));
        $this->assertSame(9_999_999_999, HdvTax::compute(9_999_999_999, 100.0));
    }
}
