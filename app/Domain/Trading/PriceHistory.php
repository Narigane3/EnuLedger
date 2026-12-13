<?php

namespace App\Domain\Trading;

/** Statistics over a series of unit prices typed by the player (CDC F11.6). */
final class PriceHistory
{
    /** @param array<int, PricePoint> $points */
    public static function stats(array $points): ?PriceStats
    {
        if ($points === []) {
            return null;
        }

        usort($points, fn (PricePoint $a, PricePoint $b) => $a->observedAt <=> $b->observedAt);

        $prices = array_map(fn (PricePoint $p) => $p->unitPrice, $points);
        $count = count($prices);
        $mean = array_sum($prices) / $count;
        $variance = array_sum(array_map(fn (int $p) => ($p - $mean) ** 2, $prices)) / $count;

        return new PriceStats(
            min: min($prices),
            avg: (int) round($mean),
            max: max($prices),
            last: $prices[$count - 1],
            volatility: $mean > 0 ? round(sqrt($variance) / $mean, 4) : 0.0,
            count: $count,
        );
    }
}
