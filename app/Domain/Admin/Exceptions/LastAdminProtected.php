<?php

namespace App\Domain\Admin\Exceptions;

use App\Domain\Shared\Exceptions\RuleViolation;

class LastAdminProtected extends RuleViolation
{
    public static function create(): self
    {
        return new self(__('The last administrator cannot be removed.'));
    }

    public function field(): string
    {
        return 'role';
    }
}
