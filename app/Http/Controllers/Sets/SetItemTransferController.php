<?php

namespace App\Http\Controllers\Sets;

use App\Actions\Sets\TransferSetItem;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sets\TransferSetItemRequest;
use App\Models\EquipmentSet;
use App\Models\SetItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class SetItemTransferController extends Controller
{
    public function __invoke(TransferSetItemRequest $request, SetItem $setItem, TransferSetItem $transferItem): RedirectResponse
    {
        $target = EquipmentSet::query()->with('character')->findOrFail($request->targetSetId());

        Gate::authorize('update', $setItem);
        Gate::authorize('update', $target);

        $transferItem->handle($setItem, $target, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Item transferred.')]);

        return back();
    }
}
