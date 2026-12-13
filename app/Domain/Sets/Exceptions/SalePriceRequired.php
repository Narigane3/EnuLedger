<?php

namespace App\Domain\Sets\Exceptions;

use App\Domain\Shared\Exceptions\RuleViolation;

class SalePriceRequired extends RuleViolation
{
    public static function create(): self
    {
        return new self(__('Enter the sale price before putting the item for sale.'));
    }

    public function field(): string
    {
        return 'sale_price';
    }
}
