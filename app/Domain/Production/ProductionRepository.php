<?php

namespace App\Domain\Production;

use App\Models\ProductionPlan;
use App\Models\ProductionPlanLine;
use Illuminate\Support\Collection;

/** Port: persistence of production plans. */
interface ProductionRepository
{
    /** @param array<string, mixed> $attributes */
    public function createPlan(array $attributes): ProductionPlan;

    /** @param array<string, mixed> $attributes */
    public function updatePlan(ProductionPlan $plan, array $attributes): ProductionPlan;

    public function deletePlan(ProductionPlan $plan): void;

    /** @param list<array<string, mixed>> $rows */
    public function addLines(ProductionPlan $plan, array $rows): void;

    /** @param array<string, mixed> $attributes */
    public function updateLine(ProductionPlanLine $line, array $attributes): ProductionPlanLine;

    /** @return Collection<int, ProductionPlanLine> with their catalogue ingredient, oldest first */
    public function lines(ProductionPlan $plan): Collection;

    /** @return Collection<int, ProductionPlan> newest first, with item and server */
    public function plansForUser(int $userId): Collection;

    /**
     * @param  list<int>  $planIds
     * @return Collection<int, ProductionPlanLine> the lines of every given plan
     */
    public function linesForPlans(array $planIds): Collection;

    public function plannedPlanId(int $userId, int $serverId, int $catalogItemId): ?int;
}
