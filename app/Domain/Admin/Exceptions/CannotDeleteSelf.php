<?php

namespace App\Domain\Admin\Exceptions;

use App\Domain\Shared\Exceptions\RuleViolation;

class CannotDeleteSelf extends RuleViolation
{
    public static function create(): self
    {
        return new self(__('You cannot delete your own account from the administration.'));
    }

    public function field(): string
    {
        return 'user';
    }
}
