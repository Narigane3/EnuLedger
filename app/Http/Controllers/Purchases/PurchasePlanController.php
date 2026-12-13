<?php

namespace App\Http\Controllers\Purchases;

use App\Actions\Purchases\GetPurchaseOptions;
use App\Actions\Purchases\GetPurchasePlan;
use App\Actions\Purchases\GetSpendingTimeline;
use App\Domain\Purchases\SaleWatch;
use App\Http\Controllers\Controller;
use App\Http\Requests\Purchases\PurchasePlanRequest;
use Inertia\Inertia;
use Inertia\Response;

/** HTTP adapter for the "next purchases" dashboard. No business logic here. */
class PurchasePlanController extends Controller
{
    public function __invoke(
        PurchasePlanRequest $request,
        GetPurchasePlan $getPlan,
        GetSpendingTimeline $getTimeline,
        GetPurchaseOptions $getOptions,
    ): Response {
        $user = $request->user();
        $options = $getOptions->handle($user);

        // Filters naming something that is not the user's are ignored.
        $characterId = $this->owned($request->characterId(), $options['characters']);
        $setId = $this->owned($request->setId(), $options['sets']);

        $result = $getPlan->handle($user, $characterId, $setId, $request->sort(), $request->budget());

        return Inertia::render('purchases/index', [
            'filters' => [
                'character' => $characterId,
                'set' => $setId,
                'sort' => $request->sort()->value,
                'budget' => $request->budget(),
            ],
            'plan' => $result['plan']->toArray(),
            'watchlist' => array_map(fn (SaleWatch $sale) => [
                'setItemId' => $sale->setItemId,
                'name' => $sale->name,
                'setId' => $sale->setId,
                'setName' => $sale->setName,
                'characterName' => $sale->characterName,
                'salePrice' => $sale->salePrice,
                'taxPaid' => $sale->taxPaid,
                'netResale' => $sale->netResale(),
                'listedAt' => $sale->listedAt?->format(DATE_ATOM),
                'daysListed' => $sale->listedAt === null ? null : (int) $sale->listedAt->diff(now())->days,
            ], $result['watchlist']),
            'timeline' => $getTimeline->handle($user, $characterId),
            'options' => ['characters' => $options['characters'], 'sets' => $options['sets']],
            'sorts' => $options['sorts'],
        ]);
    }

    /**
     * @param  list<array{id: int}>  $owned
     */
    private function owned(?int $id, array $owned): ?int
    {
        return $id !== null && in_array($id, array_column($owned, 'id'), true) ? $id : null;
    }
}
