<?php

namespace App\Domain\Stats;

/** How a ranged effect ("7 à 10 Force") is counted. Single values are the same in every mode. */
enum ValueMode: string
{
    case Min = 'min';
    case Avg = 'avg';
    case Max = 'max';
}
