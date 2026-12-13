<?php

namespace App\Http\Controllers\Production;

use App\Actions\Economy\ComputePlanProfitability;
use App\Actions\Production\BrowseRecipes;
use App\Actions\Production\ListProductionPlans;
use App\Http\Controllers\Controller;
use App\Models\Server;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductionController extends Controller
{
    public function index(Request $request, ListProductionPlans $listPlans, BrowseRecipes $recipes, ComputePlanProfitability $profitability): Response
    {
        return Inertia::render('production/index', [
            'plans' => array_map(fn (array $row) => [
                'id' => $row['plan']->id,
                'name' => $row['plan']->item->name,
                'catalogItemId' => $row['plan']->catalog_item_id,
                'imageUrl' => route('catalog.image', $row['plan']->catalog_item_id, false),
                'serverName' => $row['plan']->server->name,
                'quantity' => $row['plan']->quantity,
                'unitCost' => $row['cost']->incomplete ? null : $row['cost']->unitCost,
                'incomplete' => $row['cost']->incomplete,
                'expectedUnitPrice' => $row['expectedUnitPrice'],
                'status' => $row['plan']->status,
                'verdict' => $profitability->handle($row['plan'], $row['cost'], $row['expectedUnitPrice'], null)['verdict'] ?? 'unknown',
                'updatedAt' => $row['plan']->updated_at?->toIso8601String(),
            ], $listPlans->handle($request->user())),
            'professions' => $recipes->professions(),
            'servers' => self::servers(),
        ]);
    }

    /** @return list<array{id: int, name: string}> */
    public static function servers(): array
    {
        return array_values(Server::query()->orderBy('name')->get(['id', 'name'])
            ->map(fn (Server $s) => ['id' => $s->id, 'name' => $s->name])->all());
    }
}
