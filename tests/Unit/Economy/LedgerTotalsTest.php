<?php

namespace Tests\Unit\Economy;

use App\Domain\Economy\LedgerTotals;
use App\Domain\Sets\ItemStatus;
use App\Models\SetItem;
use PHPUnit\Framework\TestCase;

class LedgerTotalsTest extends TestCase
{
    /** @param array<string, mixed> $attributes */
    private function item(ItemStatus $status, array $attributes = []): SetItem
    {
        return new SetItem([
            'status' => $status,
            'tax_paid' => 0,
            ...$attributes,
        ]);
    }

    public function test_item_for_sale_is_a_theoretical_sale_only(): void
    {
        $totals = LedgerTotals::fromItems([
            $this->item(ItemStatus::ForSale, ['purchase_price' => 100000, 'sale_price' => 120000, 'tax_paid' => 2400]),
        ]);

        $this->assertSame(100000, $totals->invested);
        $this->assertSame(0, $totals->realizedResale);
        $this->assertSame(120000, $totals->theoreticalValue);
        $this->assertSame(2400, $totals->taxesPaid);
        $this->assertSame(102400, $totals->netCost());
        $this->assertSame(-17600, $totals->projectedNetCost());
        $this->assertSame(1, $totals->forSaleCount);
        $this->assertSame(0, $totals->soldCount);
    }

    public function test_once_sold_the_sale_is_realized(): void
    {
        $totals = LedgerTotals::fromItems([
            $this->item(ItemStatus::Sold, ['purchase_price' => 100000, 'sale_price' => 120000, 'tax_paid' => 2400]),
        ]);

        $this->assertSame(117600, $totals->realizedResale);
        $this->assertSame(0, $totals->theoreticalValue);
        $this->assertSame(2400, $totals->taxesPaid);
        $this->assertSame(-17600, $totals->netCost());
        $this->assertSame(-17600, $totals->projectedNetCost());
        $this->assertSame(1, $totals->soldCount);
    }

    public function test_a_withdrawn_item_keeps_its_tax_in_the_net_cost(): void
    {
        $totals = LedgerTotals::fromItems([
            $this->item(ItemStatus::Bought, ['purchase_price' => 100000, 'sale_price' => 120000, 'tax_paid' => 2400]),
        ]);

        $this->assertSame(0, $totals->theoreticalValue);
        $this->assertSame(2400, $totals->taxesOnUnsold);
        $this->assertSame(102400, $totals->netCost());
        $this->assertSame(102400, $totals->projectedNetCost());
    }

    public function test_items_to_buy_never_count_as_invested(): void
    {
        $totals = LedgerTotals::fromItems([
            $this->item(ItemStatus::ToBuy, ['purchase_price' => 50000, 'estimated_price' => 60000]),
        ]);

        $this->assertSame(0, $totals->invested);
        $this->assertSame(0, $totals->netCost());
    }

    public function test_empty_ledger_is_all_zero(): void
    {
        $this->assertSame(array_fill_keys(array_keys((new LedgerTotals)->toArray()), 0), LedgerTotals::fromItems([])->toArray());
    }

    public function test_plus_adds_field_by_field(): void
    {
        $a = LedgerTotals::fromItems([
            $this->item(ItemStatus::ForSale, ['purchase_price' => 100000, 'sale_price' => 120000, 'tax_paid' => 2400]),
        ]);
        $b = LedgerTotals::fromItems([
            $this->item(ItemStatus::Sold, ['purchase_price' => 40000, 'sale_price' => 50000, 'tax_paid' => 1000]),
            $this->item(ItemStatus::Equipped, ['purchase_price' => 10000]),
        ]);

        $sum = $a->plus($b);

        $this->assertSame(150000, $sum->invested);
        $this->assertSame(49000, $sum->realizedResale);
        $this->assertSame(120000, $sum->theoreticalValue);
        $this->assertSame(3400, $sum->taxesPaid);
        $this->assertSame(2400, $sum->taxesOnUnsold);
        $this->assertSame(1, $sum->soldCount);
        $this->assertSame(1, $sum->forSaleCount);
        $this->assertSame($a->netCost() + $b->netCost(), $sum->netCost());
        $this->assertSame($a->projectedNetCost() + $b->projectedNetCost(), $sum->projectedNetCost());
    }
}
