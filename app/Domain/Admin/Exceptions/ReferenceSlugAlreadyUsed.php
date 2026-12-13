<?php

namespace App\Domain\Admin\Exceptions;

use App\Domain\Shared\Exceptions\RuleViolation;

class ReferenceSlugAlreadyUsed extends RuleViolation
{
    public static function forSlug(string $slug): self
    {
        return new self(__('The identifier ":slug" is already used.', ['slug' => $slug]));
    }

    public function field(): string
    {
        return 'slug';
    }
}
