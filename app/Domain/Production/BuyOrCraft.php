<?php

namespace App\Domain\Production;

/** Buy-or-craft comparison (CDC F12.8): unknown unless both sides are fully known. */
final class BuyOrCraft
{
    /**
     * @return array{verdict: 'craft'|'buy'|'unknown', savings: int|null} savings = buy price - craft cost (negative when crafting costs more)
     */
    public static function decide(?int $craftUnitCost, bool $craftIncomplete, ?int $buyUnitPrice): array
    {
        if ($craftUnitCost === null || $craftIncomplete || $buyUnitPrice === null) {
            return ['verdict' => 'unknown', 'savings' => null];
        }

        $savings = $buyUnitPrice - $craftUnitCost;

        return ['verdict' => $savings > 0 ? 'craft' : 'buy', 'savings' => $savings];
    }
}
