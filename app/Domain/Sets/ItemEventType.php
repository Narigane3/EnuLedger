<?php

namespace App\Domain\Sets;

enum ItemEventType: string
{
    case Created = 'created';
    case StatusChanged = 'status_changed';
    case PriceChanged = 'price_changed';
    case Listed = 'listed';
    case Relisted = 'relisted';
    case Sold = 'sold';
    case Withdrawn = 'withdrawn';
    case Transferred = 'transferred';
    case Cleared = 'cleared';
}
