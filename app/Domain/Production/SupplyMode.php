<?php

namespace App\Domain\Production;

/** How an ingredient is obtained (CDC F12.3). */
enum SupplyMode: string
{
    case Buy = 'buy';
    /** Harvested: free, unless the plan values harvested resources at market price. */
    case Harvest = 'harvest';
    /** Part harvested (harvested_share %), the rest bought. */
    case Mixed = 'mixed';
}
