<?php

namespace App\Domain\Trading\Exceptions;

use App\Domain\Shared\Exceptions\RuleViolation;

class InsufficientStock extends RuleViolation
{
    public static function for(int $wanted, int $available): self
    {
        return new self(__('Not enough stock: :wanted units wanted, :available available.', ['wanted' => $wanted, 'available' => $available]));
    }

    public function field(): string
    {
        return 'lots';
    }
}
