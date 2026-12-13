<?php

namespace App\Domain\Shared;

/**
 * Parses user-typed kama amounts into integers. Money is always stored as integer kamas.
 *
 * Accepted: "90000", "90 000", "90 000 K", "90k", "1,2m", "1.5M".
 * - "m" multiplies by 1 000 000.
 * - A "k" suffix multiplies by 1 000 ("90k" = 90 000), except when the digits are already grouped
 *   by thousands as in the spreadsheet ("90 000 K", "1 295 000 K"), where K is only the unit.
 */
final class Kamas
{
    public const MAX = 9_999_999_999;

    /**
     * @return int|null null when the input is empty or unreadable
     */
    public static function parse(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if (! is_string($value)) {
            return null;
        }

        $text = str_replace(["\u{00A0}", "\u{202F}"], ' ', mb_strtolower(trim($value)));
        $grouped = (bool) preg_match('/^\d{1,3}( \d{3})+ ?k?$/', $text);
        $text = str_replace(' ', '', $text);

        if (! preg_match('/^(\d+(?:[.,]\d+)?)([km]?)$/', $text, $m)) {
            return null;
        }

        $multiplier = match (true) {
            $m[2] === 'm' => 1_000_000,
            $m[2] === 'k' && ! $grouped => 1_000,
            default => 1,
        };

        return (int) round((float) str_replace(',', '.', $m[1]) * $multiplier);
    }
}
