<?php

namespace App\Http\Controllers\Production;

use App\Actions\Production\CompareBuyOrCraft;
use App\Domain\Trading\TradingRepository;
use App\Http\Controllers\Controller;
use App\Models\CatalogItem;
use App\Models\Server;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductionCompareController extends Controller
{
    public function __invoke(Request $request, CatalogItem $catalogItem, CompareBuyOrCraft $compare, TradingRepository $trading): Response
    {
        abort_unless($catalogItem->is_active, 404);

        $serverId = Server::query()->whereKey($request->integer('server'))->value('id')
            ?? $trading->latestServerId($request->user()->id)
            ?? Server::query()->orderBy('name')->value('id');
        abort_if($serverId === null, 404);

        $result = $compare->handle($request->user(), $catalogItem, (int) $serverId);

        return Inertia::render('production/compare', [
            'item' => [
                'id' => $catalogItem->id,
                'name' => $catalogItem->name,
                'level' => $catalogItem->level,
                'imageUrl' => route('catalog.image', $catalogItem->id, false),
                'hasRecipe' => $result['craft'] !== null,
            ],
            'serverId' => (int) $serverId,
            'servers' => ProductionController::servers(),
            'craft' => $result['craft'],
            'buy' => [
                'lastUnitPrice' => $result['buy']['lastUnitPrice'],
                'avgUnitPrice' => $result['buy']['avgUnitPrice'],
                'observedAt' => $result['buy']['observedAt']?->toIso8601String(),
            ],
            'verdict' => $result['verdict'],
            'savings' => $result['savings'],
            'planId' => $result['planId'],
        ]);
    }
}
