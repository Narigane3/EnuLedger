<?php

namespace App\Domain\Trading\Exceptions;

use App\Domain\Shared\Exceptions\RuleViolation;

class UnknownTradeItem extends RuleViolation
{
    public static function create(): self
    {
        return new self(__('This item is unknown.'));
    }

    public function field(): string
    {
        return 'item_name';
    }
}
