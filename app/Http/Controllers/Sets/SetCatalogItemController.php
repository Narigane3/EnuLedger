<?php

namespace App\Http\Controllers\Sets;

use App\Actions\Sets\AddCatalogItemToSet;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sets\StoreSetCatalogItemRequest;
use App\Models\CatalogItem;
use App\Models\EquipmentSet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class SetCatalogItemController extends Controller
{
    public function store(
        StoreSetCatalogItemRequest $request,
        EquipmentSet $equipmentSet,
        AddCatalogItemToSet $addItem,
    ): RedirectResponse {
        Gate::authorize('update', $equipmentSet);

        $catalogItem = CatalogItem::query()->findOrFail($request->catalogItemId());
        $addItem->handle($equipmentSet, $catalogItem, $request->user(), lineId: $request->setItemId());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __(':name added to :set.', ['name' => $catalogItem->name, 'set' => $equipmentSet->name]),
        ]);

        return back();
    }
}
