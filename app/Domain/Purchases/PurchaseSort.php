<?php

namespace App\Domain\Purchases;

enum PurchaseSort: string
{
    case Suggested = 'suggested';
    case Priority = 'priority';
    case PriceAsc = 'price_asc';
    case PriceDesc = 'price_desc';
    case Slot = 'slot';

    public function label(): string
    {
        return match ($this) {
            self::Suggested => __('Suggested order'),
            self::Priority => __('Priority'),
            self::PriceAsc => __('Price, lowest first'),
            self::PriceDesc => __('Price, highest first'),
            self::Slot => __('Slot'),
        };
    }
}
