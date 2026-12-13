<?php

namespace App\Actions\Production;

use App\Domain\Production\PlanCost;
use App\Domain\Production\PriceBook;
use App\Domain\Production\ProductionRepository;
use App\Domain\Trading\ItemKey;
use App\Models\ProductionPlan;
use App\Models\ProductionPlanLine;
use Illuminate\Support\Collection;

class GetProductionPlan
{
    public function __construct(
        private readonly ProductionRepository $plans,
        private readonly ComputePlanCost $computeCost,
    ) {}

    /**
     * @return array{lines: Collection<int, ProductionPlanLine>, cost: PlanCost, prices: PriceBook, keys: array<int, string>, expectedUnitPrice: int|null, expectedPriceSource: 'manual'|'observation'|null}
     */
    public function handle(ProductionPlan $plan): array
    {
        $lines = $this->plans->lines($plan);
        $computed = $this->computeCost->handle($plan, $lines);

        [$expected, $source] = $this->expectedPrice($plan, $computed['prices']);

        return [
            'lines' => $lines,
            'cost' => $computed['cost'],
            'prices' => $computed['prices'],
            'keys' => $computed['keys'],
            'expectedUnitPrice' => $expected,
            'expectedPriceSource' => $source,
        ];
    }

    /** @return array{0: int|null, 1: 'manual'|'observation'|null} */
    public function expectedPrice(ProductionPlan $plan, PriceBook $book): array
    {
        if ($plan->expected_unit_price !== null) {
            return [$plan->expected_unit_price, 'manual'];
        }

        $observed = $book->quote(ItemKey::for($plan->catalog_item_id, ''))->last;

        return $observed === null ? [null, null] : [$observed, 'observation'];
    }
}
