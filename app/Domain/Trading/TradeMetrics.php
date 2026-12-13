<?php

namespace App\Domain\Trading;

use DateTimeImmutable;
use DateTimeInterface;

/**
 * Margin figures of a market order (CDC §5.11 F11.4). Revenue is the listing price (theoretical while listed,
 * realized once sold); the HDV tax is paid at every listing and is part of the cost whatever happens.
 */
final readonly class TradeMetrics
{
    public function __construct(private OrderFigures $order) {}

    public function units(): int
    {
        return $this->order->lots * $this->order->lotSize;
    }

    public function revenue(): int
    {
        return $this->order->lots * $this->order->lotPrice;
    }

    public function costBasis(): int
    {
        return $this->units() * $this->order->unitCost;
    }

    public function gross(): int
    {
        return $this->revenue() - $this->costBasis();
    }

    public function net(): int
    {
        return $this->gross() - $this->order->taxPaid;
    }

    /** Net margin over the cost basis, in percent; null when the cost basis is zero (harvested items). */
    public function marginPercent(): ?float
    {
        $cost = $this->costBasis();

        return $cost === 0 ? null : round($this->net() / $cost * 100, 2);
    }

    /** Whole days between the listing and the resolution (or `$now` while still listed). */
    public function days(?DateTimeInterface $now = null): int
    {
        $end = $this->order->resolvedAt ?? $now ?? new DateTimeImmutable;

        return max(0, (int) floor(($end->getTimestamp() - $this->order->listedAt->getTimestamp()) / 86400));
    }
}
