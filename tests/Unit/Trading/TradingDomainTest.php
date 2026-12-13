<?php

namespace Tests\Unit\Trading;

use App\Domain\Trading\Exceptions\InsufficientStock;
use App\Domain\Trading\ItemKey;
use App\Domain\Trading\OrderFigures;
use App\Domain\Trading\PriceHistory;
use App\Domain\Trading\PricePoint;
use App\Domain\Trading\StockBook;
use App\Domain\Trading\StockEntry;
use App\Domain\Trading\TradeMetrics;
use DateTimeImmutable;
use Tests\TestCase;

class TradingDomainTest extends TestCase
{
    public function test_item_keys_identify_catalogue_items_and_free_text_names(): void
    {
        $this->assertSame('c:42', ItemKey::for(42, 'Blé'));
        $this->assertSame('n:potion-de-soin', ItemKey::for(null, '  Potion de Soin '));
        $this->assertSame('n:ble', ItemKey::for(null, 'Blé'));
        $this->assertTrue(ItemKey::isValid('c:42'));
        $this->assertTrue(ItemKey::isValid('n:potion-de-soin'));
        $this->assertFalse(ItemKey::isValid('x:1'));
        $this->assertFalse(ItemKey::isValid('c:abc'));
        $this->assertSame(42, ItemKey::catalogItemId('c:42'));
        $this->assertNull(ItemKey::catalogItemId('n:ble'));
    }

    public function test_stock_book_uses_the_weighted_average_cost_and_consumes_oldest_lots_first(): void
    {
        $book = new StockBook([new StockEntry(1, 100, 50), new StockEntry(2, 100, 70)]);

        $this->assertSame(200, $book->quantity());
        $this->assertSame(60, $book->averageUnitCost());
        $this->assertSame(12000, $book->value());

        $take = $book->take(150);

        $this->assertSame(60, $take->unitCost);
        $this->assertSame([1 => 100, 2 => 50], $take->consumptions);
    }

    public function test_stock_book_rejects_more_than_available_and_handles_an_empty_stock(): void
    {
        $this->assertSame(0, (new StockBook([]))->averageUnitCost());

        $this->expectException(InsufficientStock::class);
        (new StockBook([new StockEntry(1, 10, 5)]))->take(11);
    }

    public function test_trade_metrics_of_a_sold_order(): void
    {
        $metrics = new TradeMetrics(new OrderFigures(
            lots: 2, lotSize: 10, lotPrice: 1000, unitCost: 60, taxPaid: 40,
            listedAt: new DateTimeImmutable('2026-12-01 10:00'), resolvedAt: new DateTimeImmutable('2026-12-04 11:00'),
        ));

        $this->assertSame(20, $metrics->units());
        $this->assertSame(2000, $metrics->revenue());
        $this->assertSame(1200, $metrics->costBasis());
        $this->assertSame(800, $metrics->gross());
        $this->assertSame(760, $metrics->net());
        $this->assertSame(63.33, $metrics->marginPercent());
        $this->assertSame(3, $metrics->days());
    }

    public function test_margin_is_unknown_for_a_free_item_and_days_run_until_now_while_listed(): void
    {
        $metrics = new TradeMetrics(new OrderFigures(1, 1, 500, 0, 10, new DateTimeImmutable('2026-12-01 00:00')));

        $this->assertNull($metrics->marginPercent());
        $this->assertSame(490, $metrics->net());
        $this->assertSame(5, $metrics->days(new DateTimeImmutable('2026-12-06 12:00')));
    }

    public function test_price_history_statistics(): void
    {
        $this->assertNull(PriceHistory::stats([]));

        $stats = PriceHistory::stats([
            new PricePoint(120, new DateTimeImmutable('2026-12-03')),
            new PricePoint(100, new DateTimeImmutable('2026-12-01')),
            new PricePoint(80, new DateTimeImmutable('2026-12-02')),
        ]);

        $this->assertSame(80, $stats->min);
        $this->assertSame(100, $stats->avg);
        $this->assertSame(120, $stats->max);
        $this->assertSame(120, $stats->last);
        $this->assertSame(3, $stats->count);
        $this->assertSame(0.1633, $stats->volatility);
    }
}
