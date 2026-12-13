<?php

namespace App\Http\Controllers\Trash;

use App\Actions\Trash\ListTrash;
use App\Actions\Trash\RestoreCharacter;
use App\Actions\Trash\RestoreEquipmentSet;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** HTTP adapter for the trash: only the signed-in user's own deleted data is ever visible. */
class TrashController extends Controller
{
    public function index(Request $request, ListTrash $listTrash): Response
    {
        return Inertia::render('trash/index', $listTrash->handle($request->user()));
    }

    public function restoreCharacter(Request $request, int $id, RestoreCharacter $restore): RedirectResponse
    {
        $character = $restore->handle($request->user(), $id);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Character restored.')]);

        return to_route('characters.show', $character);
    }

    public function restoreSet(Request $request, int $id, RestoreEquipmentSet $restore): RedirectResponse
    {
        $set = $restore->handle($request->user(), $id);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Set restored.')]);

        return to_route('sets.show', $set);
    }
}
