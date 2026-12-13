<?php

namespace App\Http\Controllers\Catalog;

use App\Actions\Catalog\CompareCatalogItems;
use App\Actions\Catalog\ListUserSetsForPicker;
use App\Http\Controllers\Controller;
use App\Http\Resources\CatalogCompareItemResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Side by side comparison of 2 to 4 catalogue items. Reads the local copy only. */
class CatalogCompareController extends Controller
{
    public function __invoke(Request $request, CompareCatalogItems $compare, ListUserSetsForPicker $mySets): Response|RedirectResponse
    {
        $ids = collect((array) $request->query('ids', []))
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        $result = $compare->handle($ids);

        if ($result === null) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('Select between 2 and 4 catalogue items to compare.')]);

            return to_route('catalog.index');
        }

        return Inertia::render('catalog/compare', [
            'items' => CatalogCompareItemResource::collection($result['items'])->resolve(),
            'levels' => $result['items']->pluck('level')->values()->all(),
            'rows' => $result['rows'],
            'weapon' => $result['weapon'],
            'mySets' => $mySets->handle($request->user()),
        ]);
    }
}
