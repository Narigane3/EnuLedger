<?php

namespace App\Actions\Production;

use App\Domain\Production\Exceptions\PlanAlreadyCrafted;
use App\Domain\Production\ProductionRepository;
use App\Models\ProductionPlan;
use Illuminate\Support\Arr;

class UpdateProductionPlan
{
    public function __construct(private readonly ProductionRepository $plans) {}

    /**
     * A crafted plan is history: only its notes can still change.
     *
     * @param  array<string, mixed>  $changes  quantity, server_id, tool_cost, travel_cost, minutes, expected_unit_price, value_harvested, notes
     *
     * @throws PlanAlreadyCrafted
     */
    public function handle(ProductionPlan $plan, array $changes): ProductionPlan
    {
        $allowed = Arr::only($changes, ['quantity', 'server_id', 'tool_cost', 'travel_cost', 'minutes', 'expected_unit_price', 'value_harvested', 'notes']);

        if ($plan->status === ProductionPlan::CRAFTED && array_diff(array_keys($allowed), ['notes']) !== []) {
            throw PlanAlreadyCrafted::create();
        }

        return $allowed === [] ? $plan : $this->plans->updatePlan($plan, $allowed);
    }
}
