<?php

namespace App\Domain\Characters\Exceptions;

use DomainException;

class CharacterNameAlreadyUsed extends DomainException
{
    public static function forName(string $name): self
    {
        return new self(__('You already have a character named ":name" on this server.', ['name' => $name]));
    }
}
