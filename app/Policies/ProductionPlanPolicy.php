<?php

namespace App\Policies;

use App\Models\ProductionPlan;
use App\Models\User;

class ProductionPlanPolicy
{
    public function view(User $user, ProductionPlan $plan): bool
    {
        return $plan->user_id === $user->id;
    }

    public function update(User $user, ProductionPlan $plan): bool
    {
        return $this->view($user, $plan);
    }

    public function delete(User $user, ProductionPlan $plan): bool
    {
        return $this->view($user, $plan);
    }
}
