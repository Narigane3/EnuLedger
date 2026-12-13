<?php

namespace App\Policies;

use App\Models\MarketOrder;
use App\Models\User;

class MarketOrderPolicy
{
    public function view(User $user, MarketOrder $order): bool
    {
        return $order->user_id === $user->id;
    }

    public function update(User $user, MarketOrder $order): bool
    {
        return $order->user_id === $user->id;
    }
}
