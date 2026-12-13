<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Production\ProductionRepository;
use App\Models\ProductionPlan;
use App\Models\ProductionPlanLine;
use Illuminate\Support\Collection;

class EloquentProductionRepository implements ProductionRepository
{
    public function createPlan(array $attributes): ProductionPlan
    {
        return ProductionPlan::create($attributes);
    }

    public function updatePlan(ProductionPlan $plan, array $attributes): ProductionPlan
    {
        $plan->update($attributes);

        return $plan;
    }

    public function deletePlan(ProductionPlan $plan): void
    {
        $plan->delete();
    }

    public function addLines(ProductionPlan $plan, array $rows): void
    {
        foreach ($rows as $row) {
            $plan->lines()->create($row);
        }
    }

    public function updateLine(ProductionPlanLine $line, array $attributes): ProductionPlanLine
    {
        $line->update($attributes);

        return $line;
    }

    public function lines(ProductionPlan $plan): Collection
    {
        return $plan->lines()->with('ingredient')->get();
    }

    public function plansForUser(int $userId): Collection
    {
        return ProductionPlan::query()
            ->where('user_id', $userId)
            ->with(['item', 'server'])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();
    }

    public function linesForPlans(array $planIds): Collection
    {
        return ProductionPlanLine::query()->whereIn('production_plan_id', $planIds)->orderBy('id')->get();
    }

    public function plannedPlanId(int $userId, int $serverId, int $catalogItemId): ?int
    {
        return ProductionPlan::query()
            ->where('user_id', $userId)
            ->where('server_id', $serverId)
            ->where('catalog_item_id', $catalogItemId)
            ->where('status', ProductionPlan::PLANNED)
            ->latest('id')
            ->value('id');
    }
}
