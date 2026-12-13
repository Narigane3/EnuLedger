<?php

namespace App\Domain\Admin\Exceptions;

use App\Domain\Shared\Exceptions\RuleViolation;

class ReferenceInUse extends RuleViolation
{
    public static function forName(string $name): self
    {
        return new self(__('":name" is still used and cannot be deleted.', ['name' => $name]));
    }

    public function field(): string
    {
        return 'reference';
    }
}
