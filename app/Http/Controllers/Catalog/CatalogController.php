<?php

namespace App\Http\Controllers\Catalog;

use App\Actions\Catalog\GetCatalogFilterOptions;
use App\Actions\Catalog\ListUserSetsForPicker;
use App\Actions\Catalog\ResolveTargetSet;
use App\Actions\Catalog\SearchCatalogItems;
use App\Actions\Catalog\ShowCatalogItem;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\CatalogSearchRequest;
use App\Http\Resources\CatalogItemDetailsResource;
use App\Http\Resources\CatalogItemSummaryResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** HTTP adapter of the catalogue. Reads the local copy only, never the external API. */
class CatalogController extends Controller
{
    public function index(
        CatalogSearchRequest $request,
        SearchCatalogItems $search,
        GetCatalogFilterOptions $options,
        ResolveTargetSet $resolveTargetSet,
        ListUserSetsForPicker $mySets,
    ): Response {
        $criteria = $request->criteria();
        $items = $search->handle($criteria);
        $selectedSet = $options->selectedSet($criteria);
        $targetSet = $resolveTargetSet->handle($request->user(), $request->forSetId());
        $inTargetSet = $targetSet === null
            ? []
            : $resolveTargetSet->alreadyInSet($targetSet['id'], $items->getCollection()->pluck('id')->map(fn ($id) => (int) $id)->all());

        return Inertia::render('catalog/index', [
            'filters' => [
                'q' => $criteria->query,
                'level_min' => $criteria->levelMin,
                'level_max' => $criteria->levelMax,
                'slot' => $criteria->slot,
                'type' => $criteria->typeId,
                'set' => $criteria->setId,
                'stats' => $criteria->stats,
                'sort' => $criteria->sort,
                'for_set' => $targetSet['id'] ?? null,
            ],
            'items' => [
                'data' => array_map(
                    fn (array $row) => $row + ['inTargetSet' => in_array($row['id'], $inTargetSet, true)],
                    CatalogItemSummaryResource::collection($items->getCollection())->resolve(),
                ),
                'current_page' => $items->currentPage(),
                'last_page' => $items->lastPage(),
                'total' => $items->total(),
                'per_page' => $items->perPage(),
                'from' => $items->firstItem(),
                'to' => $items->lastItem(),
            ],
            'options' => $options->handle(),
            'selectedSet' => $selectedSet === null ? null : ['id' => $selectedSet->id, 'name' => $selectedSet->name],
            'targetSet' => $targetSet,
            'mySets' => $mySets->handle($request->user()),
        ]);
    }

    public function show(Request $request, int $catalogItem, ShowCatalogItem $showItem, ListUserSetsForPicker $mySets): Response
    {
        $details = $showItem->handle($catalogItem) ?? abort(404);

        return Inertia::render('catalog/show', [
            'item' => CatalogItemDetailsResource::make($details)->resolve(),
            'mySets' => $mySets->handle($request->user()),
        ]);
    }

    /** Set name autocomplete for the set filter. */
    public function sets(Request $request, GetCatalogFilterOptions $options): JsonResponse
    {
        return response()->json($options->sets((string) $request->query('q', '')));
    }
}
