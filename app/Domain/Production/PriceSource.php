<?php

namespace App\Domain\Production;

/** Where the unit price of an ingredient comes from (CDC F12.2). */
enum PriceSource: string
{
    /** Latest price the player observed on this server. */
    case Last = 'last';
    /** Average of the observations of the last 30 days. */
    case Avg = 'avg';
    /** Weighted average cost of the units in stock. */
    case Stock = 'stock';
    /** Typed by the player on the plan line. */
    case Manual = 'manual';
}
