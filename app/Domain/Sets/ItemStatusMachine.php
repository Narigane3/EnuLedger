<?php

namespace App\Domain\Sets;

use App\Domain\Sets\Exceptions\InvalidStatusTransition;

/**
 * Status rules (CDC §5.4): an item is sold only when it goes from "for sale" to "sold".
 * Every other transition is free so that input mistakes can be corrected.
 */
final class ItemStatusMachine
{
    /**
     * @throws InvalidStatusTransition
     */
    public static function assertCanTransition(ItemStatus $from, ItemStatus $to): void
    {
        if ($from !== $to && $to === ItemStatus::Sold && $from !== ItemStatus::ForSale) {
            throw InvalidStatusTransition::toSold();
        }
    }

    /**
     * @return list<ItemStatus>
     */
    public static function allowedFrom(ItemStatus $from): array
    {
        return array_filter(
            ItemStatus::cases(),
            fn (ItemStatus $to) => $to === $from || $to !== ItemStatus::Sold || $from === ItemStatus::ForSale,
        );
    }
}
