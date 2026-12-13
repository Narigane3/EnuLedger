<?php

namespace App\Domain\Production;

/** In-memory RecipeLookup, prefetched by the application layer. */
final readonly class ArrayRecipeLookup implements RecipeLookup
{
    /** @param array<string, list<RecipeLine>> $recipes by item key */
    public function __construct(private array $recipes = []) {}

    public function recipeFor(string $itemKey): ?array
    {
        return $this->recipes[$itemKey] ?? null;
    }
}
