<?php

namespace App\Domain\Stats;

/** Which items count: planned = every item but the sold ones; actual = only the equipped ones. */
enum StatsView: string
{
    case Planned = 'planned';
    case Actual = 'actual';
}
