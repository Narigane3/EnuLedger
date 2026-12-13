<?php

namespace App\Domain\Production;

use Carbon\CarbonInterface;

/** Port: the user's observed prices and stock on a server, as a PriceBook. */
interface PriceBookSource
{
    /** @param list<string> $keys item keys ("c:12", "n:consumable-141") */
    public function forKeys(int $userId, int $serverId, array $keys): PriceBook;

    /** When the player last observed a price for the item on that server. */
    public function lastObservedAt(int $userId, int $serverId, string $key): ?CarbonInterface;
}
