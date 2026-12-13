<?php

namespace App\Domain\Trading\Exceptions;

use App\Domain\Shared\Exceptions\RuleViolation;

class CharacterServerMismatch extends RuleViolation
{
    public static function create(): self
    {
        return new self(__('This character does not play on the selected server.'));
    }

    public function field(): string
    {
        return 'character_id';
    }
}
