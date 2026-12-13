<?php

namespace App\Domain\Stats\Exceptions;

use App\Domain\Shared\Exceptions\RuleViolation;

class UnknownStat extends RuleViolation
{
    public static function forStat(string $stat): self
    {
        return new self(__('":stat" is not a characteristic that can be added.', ['stat' => $stat]));
    }

    public function field(): string
    {
        return 'characteristics';
    }
}
