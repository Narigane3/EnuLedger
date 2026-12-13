<?php

namespace App\Domain\Production\Exceptions;

use App\Domain\Shared\Exceptions\RuleViolation;

class PlanAlreadyCrafted extends RuleViolation
{
    public static function create(): self
    {
        return new self(__('This plan has already been crafted.'));
    }

    public function field(): string
    {
        return 'plan';
    }
}
