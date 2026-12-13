<?php

namespace App\Domain\Sets\Exceptions;

use App\Domain\Shared\Exceptions\RuleViolation;

class CatalogItemNotEquippable extends RuleViolation
{
    public static function forItem(string $name): self
    {
        return new self(__('":name" cannot be added to a set (no equipment slot or no longer available).', ['name' => $name]));
    }

    public function field(): string
    {
        return 'catalog_item_id';
    }
}
