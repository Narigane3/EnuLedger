<?php

namespace App\Domain\Sets\Exceptions;

use App\Domain\Shared\Exceptions\RuleViolation;

class InvalidStatusTransition extends RuleViolation
{
    public static function toSold(): self
    {
        return new self(__('An item can only be marked as sold when it is for sale.'));
    }

    public function field(): string
    {
        return 'status';
    }
}
