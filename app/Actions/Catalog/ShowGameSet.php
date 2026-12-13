<?php

namespace App\Actions\Catalog;

use App\Domain\Catalog\CatalogQuery;
use App\Domain\Catalog\SetBonuses;
use App\Models\CatalogItem;
use App\Models\GameSet;
use Illuminate\Support\Collection;

class ShowGameSet
{
    public function __construct(private readonly CatalogQuery $catalog) {}

    /**
     * @return array{set: GameSet, bonuses: array<int, array{pieces: int, effects: list<string>}>, pieces: Collection<int, CatalogItem>}|null
     */
    public function handle(int $id): ?array
    {
        $set = $this->catalog->findSet($id);

        if ($set === null || ! $set->is_active) {
            return null;
        }

        return [
            'set' => $set,
            'bonuses' => SetBonuses::group($set->bonuses),
            'pieces' => $this->catalog->setPiecesBySlot($set),
        ];
    }
}
