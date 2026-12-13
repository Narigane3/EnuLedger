<?php

namespace App\Domain\Stats;

enum ConstraintKind: string
{
    case Level = 'level';
    case Characteristic = 'characteristic';
    case Other = 'other';
}
