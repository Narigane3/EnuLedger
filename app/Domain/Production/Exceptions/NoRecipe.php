<?php

namespace App\Domain\Production\Exceptions;

use App\Domain\Shared\Exceptions\RuleViolation;

class NoRecipe extends RuleViolation
{
    public static function create(): self
    {
        return new self(__('This item has no recipe.'));
    }

    public function field(): string
    {
        return 'catalog_item_id';
    }
}
