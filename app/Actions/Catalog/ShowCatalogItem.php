<?php

namespace App\Actions\Catalog;

use App\Domain\Catalog\CatalogItemDetails;
use App\Domain\Catalog\CatalogQuery;
use App\Domain\Catalog\ConditionFormatter;
use App\Models\GameSetBonus;
use Illuminate\Support\Collection;

class ShowCatalogItem
{
    public function __construct(private readonly CatalogQuery $catalog) {}

    public function handle(int $id): ?CatalogItemDetails
    {
        $item = $this->catalog->findItem($id);

        if ($item === null || ! $item->is_active) {
            return null;
        }

        $set = $item->gameSet;

        return new CatalogItemDetails(
            $item,
            ConditionFormatter::format($item->conditions),
            $this->recipe($item->recipe ?? []),
            $set === null ? [] : $this->bonuses($set->bonuses),
            $set === null ? new Collection : $this->catalog->setPieces($set),
        );
    }

    /**
     * @param  list<array<string, mixed>>  $recipe
     * @return array<int, array{name: string, quantity: int, catalogItemId: int|null}>
     */
    private function recipe(array $recipe): array
    {
        $byCategory = ['resource' => [], 'equipment' => []];
        foreach ($recipe as $line) {
            $byCategory[($line['item_subtype'] ?? 'resources') === 'resources' ? 'resource' : 'equipment'][] = (int) $line['item_ankama_id'];
        }

        $found = [];
        foreach ($byCategory as $category => $ids) {
            $found[$category] = $ids === [] ? new Collection : $this->catalog->findByAnkamaIds($category, $ids);
        }

        return array_map(function (array $line) use ($found) {
            $category = ($line['item_subtype'] ?? 'resources') === 'resources' ? 'resource' : 'equipment';
            $ingredient = $found[$category]->get((int) $line['item_ankama_id']);

            return [
                'name' => $ingredient->name ?? 'Objet #'.$line['item_ankama_id'],
                'quantity' => (int) $line['quantity'],
                'catalogItemId' => $ingredient?->id,
            ];
        }, $recipe);
    }

    /**
     * @param  Collection<int, GameSetBonus>  $bonuses
     * @return array<int, array{pieces: int, effects: list<string>}>
     */
    private function bonuses(Collection $bonuses): array
    {
        return $bonuses->groupBy('pieces')
            ->map(fn (Collection $group, $pieces) => [
                'pieces' => (int) $pieces,
                'effects' => array_values($group->map(fn (GameSetBonus $bonus) => $bonus->formatted)->all()),
            ])
            ->sortBy('pieces')
            ->values()
            ->all();
    }
}
