<?php

namespace App\Domain\Production\Exceptions;

use App\Domain\Shared\Exceptions\RuleViolation;

class PlanIncomplete extends RuleViolation
{
    public static function create(int $missing): self
    {
        return new self(__('The plan cannot be completed: :count ingredient price(s) are still missing.', ['count' => $missing]));
    }

    public function field(): string
    {
        return 'plan';
    }
}
