<?php

namespace App\Domain\Stats;

enum LevelMode: string
{
    /** Reference level = highest item level of the counted items. */
    case Computed = 'computed';
    /** Reference level typed by the user, used to check the items. */
    case Manual = 'manual';
}
