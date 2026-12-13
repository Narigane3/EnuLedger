<?php

namespace App\Http\Controllers\Sets;

use App\Actions\Sets\ListItemHistory;
use App\Http\Controllers\Controller;
use App\Http\Resources\ItemEventResource;
use App\Models\SetItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class SetItemHistoryController extends Controller
{
    public function __invoke(SetItem $setItem, ListItemHistory $listHistory): JsonResponse
    {
        Gate::authorize('view', $setItem);

        return response()->json(ItemEventResource::collection($listHistory->handle($setItem))->resolve());
    }
}
