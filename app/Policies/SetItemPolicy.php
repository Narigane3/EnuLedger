<?php

namespace App\Policies;

use App\Models\SetItem;
use App\Models\User;

class SetItemPolicy
{
    public function view(User $user, SetItem $item): bool
    {
        return $item->equipmentSet->character->user_id === $user->id;
    }

    public function update(User $user, SetItem $item): bool
    {
        return $this->view($user, $item);
    }

    public function delete(User $user, SetItem $item): bool
    {
        return $this->view($user, $item);
    }
}
