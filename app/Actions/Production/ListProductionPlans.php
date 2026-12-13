<?php

namespace App\Actions\Production;

use App\Domain\Production\PlanCost;
use App\Domain\Production\ProductionRepository;
use App\Models\ProductionPlan;
use App\Models\User;

class ListProductionPlans
{
    public function __construct(
        private readonly ProductionRepository $plans,
        private readonly ComputePlanCost $computeCost,
        private readonly GetProductionPlan $getPlan,
    ) {}

    /**
     * @return list<array{plan: ProductionPlan, cost: PlanCost, expectedUnitPrice: int|null}>
     */
    public function handle(User $user): array
    {
        $plans = $this->plans->plansForUser($user->id);
        $linesByPlan = $this->plans->linesForPlans(array_values($plans->pluck('id')->all()))->groupBy('production_plan_id');

        return array_values($plans->map(function (ProductionPlan $plan) use ($linesByPlan) {
            $computed = $this->computeCost->handle($plan, $linesByPlan->get($plan->id, collect()));
            [$expected] = $this->getPlan->expectedPrice($plan, $computed['prices']);

            return ['plan' => $plan, 'cost' => $computed['cost'], 'expectedUnitPrice' => $expected];
        })->all());
    }
}
