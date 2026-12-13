<?php

namespace App\Policies;

use App\Models\EquipmentSet;
use App\Models\User;

class EquipmentSetPolicy
{
    public function view(User $user, EquipmentSet $set): bool
    {
        return $set->character->user_id === $user->id;
    }

    public function update(User $user, EquipmentSet $set): bool
    {
        return $this->view($user, $set);
    }

    public function delete(User $user, EquipmentSet $set): bool
    {
        return $this->view($user, $set);
    }
}
