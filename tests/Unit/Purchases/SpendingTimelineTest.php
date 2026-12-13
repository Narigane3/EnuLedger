<?php

namespace Tests\Unit\Purchases;

use App\Domain\Purchases\SpendingTimeline;
use App\Domain\Purchases\TimelineItem;
use App\Domain\Sets\ItemStatus;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class SpendingTimelineTest extends TestCase
{
    private function item(ItemStatus $status, ?int $price, ?string $bought, string $slot = 'Chapeau', string $character = 'Iopix', ?int $sale = null, int $tax = 0, ?string $sold = null): TimelineItem
    {
        return new TimelineItem(
            $slot,
            $character,
            $status,
            $price,
            $bought === null ? null : new DateTimeImmutable($bought),
            $sale,
            $tax,
            $sold === null ? null : new DateTimeImmutable($sold),
        );
    }

    public function test_it_always_returns_twelve_months_ending_with_the_current_one(): void
    {
        $result = (new SpendingTimeline)->build([], new DateTimeImmutable('2026-12-13'));

        $this->assertCount(12, $result['months']);
        $this->assertSame('2026-01', $result['months'][0]['month']);
        $this->assertSame('2026-12', $result['months'][11]['month']);
        $this->assertSame(0, $result['months'][11]['cumulativeNet']);
    }

    public function test_spent_resold_net_and_cumulative_net(): void
    {
        $now = new DateTimeImmutable('2026-12-13');
        $result = (new SpendingTimeline)->build([
            $this->item(ItemStatus::Equipped, 100000, '2026-10-05'),
            $this->item(ItemStatus::Sold, 100000, '2026-10-20', sale: 120000, tax: 2400, sold: '2026-11-15'),
            $this->item(ItemStatus::Bought, 50000, '2026-12-01'),
        ], $now);

        $months = array_column($result['months'], null, 'month');

        $this->assertSame(['spent' => 200000, 'resold' => 0, 'net' => 200000, 'cumulativeNet' => 200000], array_intersect_key($months['2026-10'], array_flip(['spent', 'resold', 'net', 'cumulativeNet'])));
        $this->assertSame(['spent' => 0, 'resold' => 117600, 'net' => -117600, 'cumulativeNet' => 82400], array_intersect_key($months['2026-11'], array_flip(['spent', 'resold', 'net', 'cumulativeNet'])));
        $this->assertSame(132400, $months['2026-12']['cumulativeNet']);
    }

    public function test_movements_before_the_window_start_the_cumulative_series(): void
    {
        $result = (new SpendingTimeline)->build([
            $this->item(ItemStatus::Equipped, 70000, '2025-03-10'),
            $this->item(ItemStatus::Equipped, 10000, '2026-12-02'),
        ], new DateTimeImmutable('2026-12-13'));

        $this->assertSame(70000, $result['months'][0]['cumulativeNet']);
        $this->assertSame(80000, $result['months'][11]['cumulativeNet']);
        $this->assertSame(10000, $result['months'][11]['spent']);
    }

    public function test_breakdowns_only_count_owned_items_largest_first(): void
    {
        $result = (new SpendingTimeline)->build([
            $this->item(ItemStatus::Equipped, 100, '2026-12-01', 'Chapeau', 'Iopix'),
            $this->item(ItemStatus::Bought, 300, '2026-12-01', 'Anneau', 'Iopix'),
            $this->item(ItemStatus::Bought, 50, '2026-12-01', 'Anneau', 'Cra'),
            $this->item(ItemStatus::ToBuy, 9999, null, 'Cape', 'Cra'),
        ], new DateTimeImmutable('2026-12-13'));

        $this->assertSame([['name' => 'Anneau', 'amount' => 350], ['name' => 'Chapeau', 'amount' => 100]], $result['bySlot']);
        $this->assertSame([['name' => 'Iopix', 'amount' => 400], ['name' => 'Cra', 'amount' => 50]], $result['byCharacter']);
    }
}
