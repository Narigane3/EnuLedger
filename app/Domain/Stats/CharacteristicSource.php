<?php

namespace App\Domain\Stats;

enum CharacteristicSource: string
{
    case Base = 'base';
    case Scroll = 'scroll';
    case Manual = 'manual';
}
