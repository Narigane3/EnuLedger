<?php

namespace App\Http\Controllers\Sets;

use App\Actions\Sets\AddSetItem;
use App\Actions\Sets\ClearSetItem;
use App\Actions\Sets\RemoveSetItem;
use App\Actions\Sets\UpdateSetItem;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sets\StoreSetItemRequest;
use App\Http\Requests\Sets\UpdateSetItemRequest;
use App\Models\EquipmentSet;
use App\Models\SetItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class SetItemController extends Controller
{
    public function store(StoreSetItemRequest $request, EquipmentSet $equipmentSet, AddSetItem $addItem): RedirectResponse
    {
        Gate::authorize('update', $equipmentSet);

        $addItem->handle($equipmentSet, $request->slotId(), $request->user());

        return back();
    }

    public function update(UpdateSetItemRequest $request, SetItem $setItem, UpdateSetItem $updateItem): RedirectResponse
    {
        Gate::authorize('update', $setItem);

        $updateItem->handle($setItem, $request->toChanges(), $request->user());

        return back();
    }

    public function clear(SetItem $setItem, ClearSetItem $clearItem): RedirectResponse
    {
        Gate::authorize('update', $setItem);

        $clearItem->handle($setItem, request()->user());

        return back();
    }

    public function destroy(SetItem $setItem, RemoveSetItem $removeItem): RedirectResponse
    {
        Gate::authorize('delete', $setItem);

        $removeItem->handle($setItem);

        return back();
    }
}
