<?php

namespace App\Domain\Production;

use Carbon\CarbonInterface;

/** Port: the user's observed prices and stock on a server, as a PriceBook. */
interface PriceBookSource
{
    /** @param list<string> $keys item keys ("c:12", "n:consumable-141") */
    public function forKeys(int $userId, int $serverId, array $keys): PriceBook;

    /**
     * When each price was last typed: the latest price observation and the latest stock lot still holding units.
     *
     * @param  list<string>  $keys
     * @return array<string, array{observation: CarbonInterface|null, stock: CarbonInterface|null}>
     */
    public function observationDates(int $userId, int $serverId, array $keys): array;

    /** When the player last observed a price for the item on that server. */
    public function lastObservedAt(int $userId, int $serverId, string $key): ?CarbonInterface;
}
