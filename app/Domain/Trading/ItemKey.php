<?php

namespace App\Domain\Trading;

use Illuminate\Support\Str;

/**
 * Identity of a traded item: a catalogue item ("c:123") or, for items the catalogue does not know
 * (consumables...), the slug of its normalized name ("n:potion-de-soin").
 */
final class ItemKey
{
    public static function for(?int $catalogItemId, string $name): string
    {
        if ($catalogItemId !== null) {
            return 'c:'.$catalogItemId;
        }

        return 'n:'.Str::slug(Str::ascii(Str::lower(trim($name))));
    }

    public static function isValid(string $key): bool
    {
        return preg_match('/^(c:\d+|n:[a-z0-9-]+)$/', $key) === 1;
    }

    public static function catalogItemId(string $key): ?int
    {
        return preg_match('/^c:(\d+)$/', $key, $m) === 1 ? (int) $m[1] : null;
    }
}
