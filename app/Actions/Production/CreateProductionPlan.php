<?php

namespace App\Actions\Production;

use App\Domain\Production\Exceptions\NoRecipe;
use App\Domain\Production\PriceSource;
use App\Domain\Production\ProductionRepository;
use App\Domain\Production\RecipeCatalog;
use App\Models\CatalogItem;
use App\Models\ProductionPlan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateProductionPlan
{
    public function __construct(
        private readonly ProductionRepository $plans,
        private readonly RecipeCatalog $recipes,
    ) {}

    /**
     * The ingredient lines are generated from the catalogue recipe. Consumables are not in the catalogue, so
     * their price has to be typed (price source "manual" by default).
     *
     * @throws NoRecipe
     */
    public function handle(User $user, CatalogItem $item, int $serverId, int $quantity = 1): ProductionPlan
    {
        if ($item->category !== 'equipment' || ! $item->is_active || empty($item->recipe)) {
            throw NoRecipe::create();
        }

        $ingredients = $this->recipes->ingredients($item->recipe);

        return DB::transaction(function () use ($user, $item, $serverId, $quantity, $ingredients) {
            $plan = $this->plans->createPlan([
                'user_id' => $user->id,
                'server_id' => $serverId,
                'catalog_item_id' => $item->id,
                'quantity' => max(1, $quantity),
                'status' => ProductionPlan::PLANNED,
            ]);

            $rows = [];
            foreach ($item->recipe as $row) {
                $subtype = (string) $row['item_subtype'];
                $ingredient = $ingredients[$subtype.':'.$row['item_ankama_id']] ?? null;

                $rows[] = [
                    'ingredient_ankama_id' => (int) $row['item_ankama_id'],
                    'ingredient_subtype' => $subtype,
                    'ingredient_catalog_item_id' => $ingredient?->id,
                    'name' => $ingredient !== null ? $ingredient->name : 'Ingrédient #'.$row['item_ankama_id'],
                    'quantity_per_unit' => max(1, (int) $row['quantity']),
                    'price_source' => $ingredient === null ? PriceSource::Manual->value : PriceSource::Last->value,
                ];
            }

            $this->plans->addLines($plan, $rows);

            return $plan;
        });
    }
}
