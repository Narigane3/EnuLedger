<?php

namespace App\Domain\Sets\Exceptions;

use App\Domain\Shared\Exceptions\RuleViolation;

class SetNameAlreadyUsed extends RuleViolation
{
    public static function forName(string $name): self
    {
        return new self(__('This character already has a set named ":name".', ['name' => $name]));
    }

    public function field(): string
    {
        return 'name';
    }
}
