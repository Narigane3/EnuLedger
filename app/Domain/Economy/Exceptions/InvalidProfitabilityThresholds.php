<?php

namespace App\Domain\Economy\Exceptions;

use App\Domain\Shared\Exceptions\RuleViolation;

class InvalidProfitabilityThresholds extends RuleViolation
{
    public static function amberAboveGreen(): self
    {
        return new self(__('The borderline threshold cannot be higher than the profitable threshold.'));
    }

    public function field(): string
    {
        return 'profit_amber_percent';
    }
}
