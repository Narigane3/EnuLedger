<?php

namespace App\Domain\Sets;

enum ItemStatus: string
{
    case ToBuy = 'to_buy';
    case Bought = 'bought';
    case Equipped = 'equipped';
    case ForSale = 'for_sale';
    case Sold = 'sold';

    /** True for statuses where the item is (or was) really owned. */
    public function isOwned(): bool
    {
        return in_array($this, [self::Bought, self::Equipped, self::ForSale, self::Sold], true);
    }
}
