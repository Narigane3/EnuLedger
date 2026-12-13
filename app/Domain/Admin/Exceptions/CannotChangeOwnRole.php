<?php

namespace App\Domain\Admin\Exceptions;

use App\Domain\Shared\Exceptions\RuleViolation;

class CannotChangeOwnRole extends RuleViolation
{
    public static function create(): self
    {
        return new self(__('You cannot change your own role.'));
    }

    public function field(): string
    {
        return 'role';
    }
}
