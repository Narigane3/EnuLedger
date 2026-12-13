<?php

namespace App\Http\Controllers\Sets;

use App\Actions\Sets\AddGameSetToSet;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sets\StoreSetGameSetRequest;
use App\Models\EquipmentSet;
use App\Models\GameSet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class SetGameSetController extends Controller
{
    public function store(
        StoreSetGameSetRequest $request,
        EquipmentSet $equipmentSet,
        AddGameSetToSet $addGameSet,
    ): RedirectResponse {
        Gate::authorize('update', $equipmentSet);

        $gameSet = GameSet::query()->findOrFail($request->gameSetId());
        $result = $addGameSet->handle($equipmentSet, $gameSet, $request->user());

        $message = trans_choice(':count piece added.|:count pieces added.', count($result['added']));

        if ($result['skipped'] !== []) {
            $names = collect($result['skipped'])->pluck('name')->take(3)->implode(', ');
            $more = count($result['skipped']) - 3;
            $message .= ' '.__('Skipped: :names', ['names' => $names.($more > 0 ? " (+$more)" : '')]);
        }

        Inertia::flash('toast', [
            'type' => $result['skipped'] === [] ? 'success' : 'warning',
            'message' => $message,
        ]);

        return back();
    }
}
