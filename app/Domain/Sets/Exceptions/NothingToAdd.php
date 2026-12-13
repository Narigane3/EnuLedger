<?php

namespace App\Domain\Sets\Exceptions;

use App\Domain\Shared\Exceptions\RuleViolation;

class NothingToAdd extends RuleViolation
{
    public static function create(): self
    {
        return new self(__('No piece of this set could be added.'));
    }

    public function field(): string
    {
        return 'game_set_id';
    }
}
