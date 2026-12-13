<?php

namespace App\Actions\Production;

use App\Domain\Production\ProductionRepository;
use App\Models\ProductionPlan;

class DeleteProductionPlan
{
    public function __construct(private readonly ProductionRepository $plans) {}

    public function handle(ProductionPlan $plan): void
    {
        $this->plans->deletePlan($plan);
    }
}
