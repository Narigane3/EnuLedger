<?php

namespace App\Http\Controllers\Sets;

use App\Actions\Sets\DuplicateEquipmentSet;
use App\Http\Controllers\Controller;
use App\Models\EquipmentSet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class EquipmentSetDuplicateController extends Controller
{
    public function __invoke(EquipmentSet $equipmentSet, DuplicateEquipmentSet $duplicateSet): RedirectResponse
    {
        Gate::authorize('update', $equipmentSet);

        $copy = $duplicateSet->handle($equipmentSet);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Set duplicated.')]);

        return to_route('sets.show', $copy);
    }
}
