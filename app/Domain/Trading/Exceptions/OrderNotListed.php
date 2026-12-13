<?php

namespace App\Domain\Trading\Exceptions;

use App\Domain\Shared\Exceptions\RuleViolation;

class OrderNotListed extends RuleViolation
{
    public static function create(): self
    {
        return new self(__('This order is no longer listed.'));
    }

    public function field(): string
    {
        return 'order';
    }
}
