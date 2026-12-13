<?php

namespace App\Domain\Purchases;

/** Port: read access to the user's purchase candidates, sales and money movements. */
interface PurchaseSource
{
    /**
     * Items to buy: status "to buy" with a name (empty placeholder lines are not purchases).
     *
     * @return list<PlannedPurchase>
     */
    public function plannedPurchases(int $userId, ?int $characterId, ?int $setId): array;

    /** @return list<SaleWatch> */
    public function itemsForSale(int $userId, ?int $characterId, ?int $setId): array;

    /** @return list<TimelineItem> owned items (bought, equipped, for sale, sold) */
    public function timelineItems(int $userId, ?int $characterId): array;

    /** @return list<array{id: int, name: string, characterId: int}> the user's non-deleted sets */
    public function sets(int $userId): array;

    /** @return list<array{id: int, name: string}> the user's non-deleted characters */
    public function characters(int $userId): array;
}
