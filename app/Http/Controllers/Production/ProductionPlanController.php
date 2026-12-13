<?php

namespace App\Http\Controllers\Production;

use App\Actions\Economy\ComputePlanProfitability;
use App\Actions\Economy\GetEconomySettings;
use App\Actions\Production\CompleteProductionPlan;
use App\Actions\Production\CreateProductionPlan;
use App\Actions\Production\DeleteProductionPlan;
use App\Actions\Production\GetProductionPlan;
use App\Actions\Production\UpdatePlanLine;
use App\Actions\Production\UpdateProductionPlan;
use App\Domain\Production\PriceBookSource;
use App\Domain\Production\PriceSource;
use App\Domain\Production\ProfessionResolver;
use App\Http\Controllers\Controller;
use App\Http\Requests\Production\StoreProductionPlanRequest;
use App\Http\Requests\Production\UpdatePlanLineRequest;
use App\Http\Requests\Production\UpdateProductionPlanRequest;
use App\Models\CatalogItem;
use App\Models\ProductionPlan;
use App\Models\ProductionPlanLine;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** HTTP adapter of production plans: authorises, calls one action, shapes the response. */
class ProductionPlanController extends Controller
{
    public function store(StoreProductionPlanRequest $request, CreateProductionPlan $createPlan): RedirectResponse
    {
        $item = CatalogItem::query()->findOrFail($request->integer('catalog_item_id'));

        $plan = $createPlan->handle($request->user(), $item, $request->integer('server_id'), $request->quantity());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Production plan created.')]);

        return to_route('production.plans.show', $plan);
    }

    public function show(
        Request $request,
        ProductionPlan $plan,
        GetProductionPlan $getPlan,
        ProfessionResolver $professions,
        ComputePlanProfitability $profitability,
        GetEconomySettings $economySettings,
        PriceBookSource $priceDates,
    ): Response {
        Gate::authorize('view', $plan);

        $plan->load(['item.type', 'server']);
        $data = $getPlan->handle($plan);
        $cost = $data['cost'];
        $staleDays = $economySettings->handle($request->user())->staleDays;
        $dates = $priceDates->observationDates(
            $plan->user_id,
            $plan->server_id,
            array_values(array_unique(array_values($data['keys']))),
        );

        return Inertia::render('production/plan', [
            'plan' => [
                'id' => $plan->id,
                'status' => $plan->status,
                'serverId' => $plan->server_id,
                'serverName' => $plan->server->name,
                'quantity' => $plan->quantity,
                'toolCost' => $plan->tool_cost,
                'travelCost' => $plan->travel_cost,
                'minutes' => $plan->minutes,
                'expectedUnitPrice' => $plan->expected_unit_price,
                'valueHarvested' => $plan->value_harvested,
                'notes' => $plan->notes,
                'item' => [
                    'id' => $plan->item->id,
                    'name' => $plan->item->name,
                    'level' => $plan->item->level,
                    'imageUrl' => route('catalog.image', $plan->item->id, false),
                    'profession' => $professions->forType($plan->item->type?->name)['name'],
                ],
            ],
            'lines' => $data['lines']->map(function (ProductionPlanLine $line) use ($cost, $data, $dates, $staleDays) {
                $lineCost = $cost->line($line->id);
                $observedAt = $this->observedAt($line, $lineCost->crafted, $dates[$data['keys'][$line->id] ?? ''] ?? null);

                return [
                    'id' => $line->id,
                    'ingredientName' => $line->name,
                    'ingredientCatalogItemId' => $line->ingredient_catalog_item_id,
                    'imageUrl' => $line->ingredient_catalog_item_id ? route('catalog.image', $line->ingredient_catalog_item_id, false) : null,
                    'subtype' => $line->ingredient_subtype,
                    'quantityPerUnit' => $line->quantity_per_unit,
                    'totalQuantity' => $lineCost->totalQuantity,
                    'priceSource' => $line->price_source,
                    'supplyMode' => $line->supply_mode,
                    'harvestedShare' => $line->harvested_share,
                    'manualUnitPrice' => $line->manual_unit_price,
                    'craftIntermediate' => $line->craft_intermediate,
                    'hasRecipe' => $line->ingredient_catalog_item_id !== null && ! empty($line->ingredient->recipe),
                    'unitPrice' => $lineCost->unitPrice,
                    'priceMissing' => $lineCost->priceMissing,
                    'lineCostPerUnit' => $lineCost->costPerUnit,
                    'stockQuantity' => $lineCost->stockQuantity,
                    'toBuy' => $lineCost->toBuy,
                    'toBuyCost' => $lineCost->toBuyCost,
                    'observedAt' => $observedAt?->toIso8601String(),
                    'priceStale' => $observedAt !== null && $observedAt->lt(now()->subDays($staleDays)),
                ];
            })->values()->all(),
            'cost' => [
                'materialsPerUnit' => $cost->materialsPerUnit,
                'annexPerUnit' => $cost->annexPerUnit,
                'unitCost' => $cost->unitCost,
                'totalCost' => $cost->totalCost,
                'incomplete' => $cost->incomplete,
                'missingCount' => $cost->missingCount,
                'toBuyCost' => $cost->toBuyCost,
                'expectedUnitPrice' => $data['expectedUnitPrice'],
                'expectedPriceSource' => $data['expectedPriceSource'],
            ],
            'profitability' => $profitability->handle($plan, $cost, $data['expectedUnitPrice'], $data['expectedPriceSource']),
            'servers' => ProductionController::servers(),
        ]);
    }

    /**
     * Date of the observation behind the unit price of a line: the latest price for "last" and "average", the latest
     * stock lot for "stock"; nothing for a manual price or a crafted intermediate.
     *
     * @param  array{observation: CarbonInterface|null, stock: CarbonInterface|null}|null  $dates
     */
    private function observedAt(ProductionPlanLine $line, bool $crafted, ?array $dates): ?CarbonInterface
    {
        if ($crafted || $dates === null) {
            return null;
        }

        return match (PriceSource::tryFrom($line->price_source)) {
            PriceSource::Last, PriceSource::Avg => $dates['observation'],
            PriceSource::Stock => $dates['stock'],
            default => null,
        };
    }

    public function update(UpdateProductionPlanRequest $request, ProductionPlan $plan, UpdateProductionPlan $updatePlan): RedirectResponse
    {
        Gate::authorize('update', $plan);

        $updatePlan->handle($plan, $request->changes());

        return back();
    }

    public function updateLine(UpdatePlanLineRequest $request, ProductionPlan $plan, ProductionPlanLine $line, UpdatePlanLine $updateLine): RedirectResponse
    {
        Gate::authorize('update', $plan);
        abort_unless($line->production_plan_id === $plan->id, 404);

        $updateLine->handle($plan, $line, $request->changes());

        return back();
    }

    public function complete(Request $request, ProductionPlan $plan, CompleteProductionPlan $completePlan): RedirectResponse
    {
        Gate::authorize('update', $plan);

        $result = $completePlan->handle($request->user(), $plan);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':count units added to the stock (:units ingredient units used).', ['count' => $plan->quantity, 'units' => $result['consumed']])]);

        return back();
    }

    public function destroy(ProductionPlan $plan, DeleteProductionPlan $deletePlan): RedirectResponse
    {
        Gate::authorize('delete', $plan);

        $deletePlan->handle($plan);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Production plan deleted.')]);

        return to_route('production.index');
    }
}
