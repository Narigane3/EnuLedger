<?php

namespace App\Actions\Production;

use App\Domain\Production\ArrayRecipeLookup;
use App\Domain\Production\LineInput;
use App\Domain\Production\PlanCost;
use App\Domain\Production\PlanInput;
use App\Domain\Production\PriceBook;
use App\Domain\Production\PriceBookSource;
use App\Domain\Production\PriceSource;
use App\Domain\Production\ProductionCostCalculator;
use App\Domain\Production\RecipeCatalog;
use App\Domain\Production\RecipeLine;
use App\Domain\Production\SupplyMode;
use App\Domain\Trading\ItemKey;
use App\Models\CatalogItem;
use App\Models\ProductionPlan;
use App\Models\ProductionPlanLine;
use Illuminate\Support\Collection;

/**
 * Builds the calculator input (lines, price book, recipes of the intermediate products) from the database and
 * runs ProductionCostCalculator. The one place where persistence meets the pure cost rules.
 */
class ComputePlanCost
{
    private const RECIPE_DEPTH = 3;

    public function __construct(
        private readonly RecipeCatalog $recipes,
        private readonly PriceBookSource $prices,
        private readonly ProductionCostCalculator $calculator,
    ) {}

    /** Item key of a recipe ingredient: the catalogue item, or a stable key for unknown ones (consumables). */
    public static function ingredientKey(?int $catalogItemId, string $subtype, int $ankamaId): string
    {
        return $catalogItemId !== null ? ItemKey::for($catalogItemId, '') : 'n:'.$subtype.'-'.$ankamaId;
    }

    /**
     * @param  Collection<int, ProductionPlanLine>  $lines  with their `ingredient` relation loaded
     * @return array{cost: PlanCost, prices: PriceBook, keys: array<int, string>}
     */
    public function handle(ProductionPlan $plan, Collection $lines): array
    {
        $inputs = $lines->map(fn (ProductionPlanLine $line) => new LineInput(
            id: $line->id,
            key: self::ingredientKey($line->ingredient_catalog_item_id, $line->ingredient_subtype, $line->ingredient_ankama_id),
            name: $line->name,
            quantityPerUnit: $line->quantity_per_unit,
            priceSource: PriceSource::tryFrom($line->price_source) ?? PriceSource::Last,
            supplyMode: SupplyMode::tryFrom($line->supply_mode) ?? SupplyMode::Buy,
            harvestedShare: $line->harvested_share,
            manualUnitPrice: $line->manual_unit_price,
            craftIntermediate: $line->craft_intermediate,
        ))->values()->all();
        $inputs = array_values($inputs);

        $roots = $lines
            ->filter(fn (ProductionPlanLine $line) => $line->craft_intermediate && $line->ingredient?->recipe)
            ->map(fn (ProductionPlanLine $line) => $line->ingredient)
            ->filter()
            ->values();

        [$lookup, $recipeKeys] = $this->prefetchRecipes($roots);

        $keys = array_values(array_unique([ItemKey::for($plan->catalog_item_id, ''), ...array_map(fn (LineInput $l) => $l->key, $inputs), ...$recipeKeys]));
        $book = $this->prices->forKeys($plan->user_id, $plan->server_id, $keys);

        $cost = $this->calculator->calculate(
            new PlanInput($plan->quantity, (int) $plan->tool_cost, (int) $plan->travel_cost, (bool) $plan->value_harvested, $inputs),
            $book,
            $lookup,
        );

        return ['cost' => $cost, 'prices' => $book, 'keys' => array_combine(array_map(fn (LineInput $l) => $l->id, $inputs), array_map(fn (LineInput $l) => $l->key, $inputs)) ?: []];
    }

    /**
     * Recipes of the intermediate products, level by level (3 batched rounds at most).
     *
     * @param  Collection<int, CatalogItem>  $roots
     * @return array{0: ArrayRecipeLookup, 1: list<string>} the lookup and every ingredient key it mentions
     */
    private function prefetchRecipes(Collection $roots): array
    {
        $recipes = [];
        $keys = [];
        $level = $roots->all();

        for ($depth = 0; $depth < self::RECIPE_DEPTH && $level !== []; $depth++) {
            $refs = [];
            foreach ($level as $item) {
                foreach ($item->recipe ?? [] as $row) {
                    $refs[] = $row;
                }
            }

            $resolved = $this->recipes->ingredients($refs);
            $next = [];

            foreach ($level as $item) {
                $key = ItemKey::for($item->id, $item->name);
                if (isset($recipes[$key])) {
                    continue;
                }

                $recipes[$key] = [];
                foreach ($item->recipe ?? [] as $row) {
                    $ingredient = $resolved[$row['item_subtype'].':'.$row['item_ankama_id']] ?? null;
                    $ingredientKey = self::ingredientKey($ingredient?->id, (string) $row['item_subtype'], (int) $row['item_ankama_id']);
                    $keys[] = $ingredientKey;
                    $recipes[$key][] = new RecipeLine($ingredientKey, $ingredient !== null ? $ingredient->name : 'Ingrédient #'.$row['item_ankama_id'], (int) $row['quantity']);

                    if ($ingredient !== null && $ingredient->recipe) {
                        $next[$ingredient->id] = $ingredient;
                    }
                }
            }

            $level = array_values($next);
        }

        return [new ArrayRecipeLookup($recipes), $keys];
    }
}
