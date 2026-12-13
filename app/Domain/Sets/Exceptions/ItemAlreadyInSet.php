<?php

namespace App\Domain\Sets\Exceptions;

use App\Domain\Shared\Exceptions\RuleViolation;

class ItemAlreadyInSet extends RuleViolation
{
    public static function forItem(string $name): self
    {
        return new self(__('":name" is already in this set.', ['name' => $name]));
    }

    public function field(): string
    {
        return 'catalog_item_id';
    }
}
