<?php

namespace App\Http\Controllers\Catalog;

use App\Actions\Catalog\ListUserSetsForPicker;
use App\Actions\Catalog\ShowGameSet;
use App\Http\Controllers\Controller;
use App\Http\Resources\CatalogPieceResource;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Page of a panoplie (game set): bonuses by piece count and every piece. */
class GameSetController extends Controller
{
    public function show(Request $request, int $gameSet, ShowGameSet $showGameSet, ListUserSetsForPicker $mySets): Response
    {
        $page = $showGameSet->handle($gameSet) ?? abort(404);
        $set = $page['set'];

        return Inertia::render('catalog/game-set', [
            'gameSet' => [
                'id' => $set->id,
                'name' => $set->name,
                'level' => $set->level,
                'itemsCount' => $set->items_count,
                'bonuses' => $page['bonuses'],
                'pieces' => CatalogPieceResource::collection($page['pieces'])->resolve(),
            ],
            'mySets' => $mySets->handle($request->user()),
        ]);
    }
}
