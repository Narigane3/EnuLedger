<?php

namespace App\Domain\Catalog;

use App\Models\CatalogItem;
use Illuminate\Support\Collection;

/** Everything the item page needs, assembled by ShowCatalogItem. */
final readonly class CatalogItemDetails
{
    /**
     * @param  array<int, array{name: string, quantity: int, catalogItemId: int|null}>  $recipe
     * @param  array<int, array{pieces: int, effects: list<string>}>  $setBonuses
     * @param  Collection<int, CatalogItem>  $setPieces
     */
    public function __construct(
        public CatalogItem $item,
        public ?string $conditionsText,
        public array $recipe,
        public array $setBonuses,
        public Collection $setPieces,
    ) {}
}
