<?php

namespace App\Domain\Stats;

enum ConstraintStatus: string
{
    case Ok = 'ok';
    case Fail = 'fail';
    /** The condition cannot be evaluated (not a level or characteristic): shown as raw text. */
    case Unknown = 'unknown';
}
