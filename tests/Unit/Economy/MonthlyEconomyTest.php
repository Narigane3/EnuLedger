<?php

namespace Tests\Unit\Economy;

use App\Domain\Economy\ClosedOrderEntry;
use App\Domain\Economy\CraftEntry;
use App\Domain\Economy\MonthlyEconomy;
use App\Domain\Economy\StuffEntry;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class MonthlyEconomyTest extends TestCase
{
    private function at(string $date): DateTimeImmutable
    {
        return new DateTimeImmutable($date);
    }

    public function test_the_last_months_end_with_the_current_one_and_cross_years(): void
    {
        $this->assertSame(['2026-10', '2026-11', '2026-12'], MonthlyEconomy::lastMonths($this->at('2026-12-31 23:59:59'), 3));
        $this->assertSame(['2026-11', '2026-12', '2027-01'], MonthlyEconomy::lastMonths($this->at('2027-01-15'), 3));
        $this->assertCount(24, MonthlyEconomy::lastMonths($this->at('2026-03-31'), 24));
    }

    public function test_stuff_trading_and_production_are_aggregated_by_month(): void
    {
        $months = ['2026-11', '2026-12'];

        $rows = MonthlyEconomy::build(
            $months,
            [
                // bought in november, never sold
                new StuffEntry(500, $this->at('2026-11-05'), false, 0, null, 0, null, true),
                // bought in december and sold in december: net resale 800 - 16
                new StuffEntry(1000, $this->at('2026-12-02'), true, 800, $this->at('2026-12-20'), 16, $this->at('2026-12-10'), true),
                // still for sale: its tax (6) is a loss attributed to the month of the listing
                new StuffEntry(300, $this->at('2026-12-03'), false, 400, null, 6, $this->at('2026-12-04'), true),
                // outside the window: ignored
                new StuffEntry(9999, $this->at('2026-01-03'), false, 0, null, 0, null, true),
            ],
            [
                new ClosedOrderEntry($this->at('2026-11-30 22:00'), -30, 30),
                new ClosedOrderEntry($this->at('2026-12-01'), 480, 20),
            ],
            [new CraftEntry($this->at('2026-12-15'), 700)],
        );

        $this->assertSame([
            'month' => '2026-11', 'stuffSpent' => 500, 'stuffResold' => 0, 'stuffNet' => 500,
            'tradingNet' => -30, 'tradingTaxes' => 30, 'productionCost' => 0, 'total' => -530,
        ], $rows[0]);

        // spent 1300, resold 784, unsold tax 6 -> stuff net 522 ; trading 480 ; total 480 - 522
        $this->assertSame([
            'month' => '2026-12', 'stuffSpent' => 1300, 'stuffResold' => 784, 'stuffNet' => 522,
            'tradingNet' => 480, 'tradingTaxes' => 20, 'productionCost' => 700, 'total' => -42,
        ], $rows[1]);
    }

    public function test_production_cost_is_informative_and_never_part_of_the_total(): void
    {
        $rows = MonthlyEconomy::build(['2026-12'], [], [], [new CraftEntry($this->at('2026-12-15'), 5000)]);

        $this->assertSame(5000, $rows[0]['productionCost']);
        $this->assertSame(0, $rows[0]['total']);
    }

    public function test_months_without_activity_are_present_with_zeros(): void
    {
        $rows = MonthlyEconomy::build(['2026-10', '2026-11'], [], [], []);

        $this->assertCount(2, $rows);
        $this->assertSame(0, $rows[0]['total']);
        $this->assertSame('2026-10', $rows[0]['month']);
    }

    public function test_items_never_owned_do_not_count_as_spending(): void
    {
        $rows = MonthlyEconomy::build(['2026-12'], [new StuffEntry(900, $this->at('2026-12-01'), false, 0, null, 0, null, false)], [], []);

        $this->assertSame(0, $rows[0]['stuffSpent']);
    }
}
