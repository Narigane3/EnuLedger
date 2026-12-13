<?php

namespace App\Domain\Economy;

/**
 * HDV listing tax: a percentage of the listing price, paid at every listing even if the item
 * does not sell. Amounts are integer kamas, rounded half up.
 */
final class HdvTax
{
    public const DEFAULT_RATE = 2.0;

    public static function compute(int $price, float $ratePercent): int
    {
        return (int) round($price * $ratePercent / 100);
    }
}
