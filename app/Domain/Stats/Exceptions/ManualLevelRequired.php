<?php

namespace App\Domain\Stats\Exceptions;

use App\Domain\Shared\Exceptions\RuleViolation;

class ManualLevelRequired extends RuleViolation
{
    public static function create(): self
    {
        return new self(__('Enter the character level to use the manual level mode.'));
    }

    public function field(): string
    {
        return 'manual_level';
    }
}
