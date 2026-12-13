<?php

namespace App\Domain\Economy;

use DateTimeInterface;

/**
 * Port: the raw money facts for the monthly economy overview. All reads are limited to the user's own non-deleted
 * data; when a server is given, stuff is limited to the characters of that server, trading and production to it.
 */
interface EconomyReport
{
    /** @return array<int, StuffEntry> items bought, listed or sold on or after $since */
    public function stuffEntries(int $userId, ?int $serverId, DateTimeInterface $since): array;

    /** @return array<int, ClosedOrderEntry> orders sold or withdrawn on or after $since */
    public function closedOrders(int $userId, ?int $serverId, DateTimeInterface $since): array;

    /** @return array<int, CraftEntry> crafted stock lots acquired on or after $since */
    public function craftedBatches(int $userId, ?int $serverId, DateTimeInterface $since): array;
}
