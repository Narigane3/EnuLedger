<?php

namespace App\Actions\Production;

use App\Domain\Production\Exceptions\PlanAlreadyCrafted;
use App\Domain\Production\ProductionRepository;
use App\Models\ProductionPlan;
use App\Models\ProductionPlanLine;
use Illuminate\Support\Arr;

class UpdatePlanLine
{
    public function __construct(private readonly ProductionRepository $plans) {}

    /**
     * @param  array<string, mixed>  $changes  price_source, supply_mode, harvested_share, manual_unit_price, craft_intermediate
     *
     * @throws PlanAlreadyCrafted
     */
    public function handle(ProductionPlan $plan, ProductionPlanLine $line, array $changes): ProductionPlanLine
    {
        if ($plan->status === ProductionPlan::CRAFTED) {
            throw PlanAlreadyCrafted::create();
        }

        $allowed = Arr::only($changes, ['price_source', 'supply_mode', 'harvested_share', 'manual_unit_price', 'craft_intermediate']);

        return $allowed === [] ? $line : $this->plans->updateLine($line, $allowed);
    }
}
