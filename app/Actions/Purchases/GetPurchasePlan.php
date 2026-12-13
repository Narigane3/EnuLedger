<?php

namespace App\Actions\Purchases;

use App\Domain\Purchases\PurchasePlan;
use App\Domain\Purchases\PurchasePlanner;
use App\Domain\Purchases\PurchaseSort;
use App\Domain\Purchases\PurchaseSource;
use App\Domain\Purchases\SaleWatch;
use App\Models\User;

class GetPurchasePlan
{
    public function __construct(
        private readonly PurchaseSource $source,
        private readonly PurchasePlanner $planner = new PurchasePlanner,
    ) {}

    /**
     * @return array{plan: PurchasePlan, watchlist: list<SaleWatch>}
     */
    public function handle(User $user, ?int $characterId, ?int $setId, PurchaseSort $sort, ?int $budget): array
    {
        $sale = $this->source->itemsForSale($user->id, $characterId, $setId);

        return [
            'plan' => $this->planner->plan($this->source->plannedPurchases($user->id, $characterId, $setId), $sale, $budget, $sort),
            'watchlist' => $sale,
        ];
    }
}
