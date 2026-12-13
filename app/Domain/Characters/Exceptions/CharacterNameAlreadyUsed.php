<?php

namespace App\Domain\Characters\Exceptions;

use App\Domain\Shared\Exceptions\RuleViolation;

class CharacterNameAlreadyUsed extends RuleViolation
{
    public static function forName(string $name): self
    {
        return new self(__('You already have a character named ":name" on this server.', ['name' => $name]));
    }

    public function field(): string
    {
        return 'name';
    }
}
