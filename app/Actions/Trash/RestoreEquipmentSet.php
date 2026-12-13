<?php

namespace App\Actions\Trash;

use App\Domain\Sets\EquipmentSetRepository;
use App\Domain\Sets\Exceptions\SetNameAlreadyUsed;
use App\Domain\Trash\TrashRepository;
use App\Models\EquipmentSet;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class RestoreEquipmentSet
{
    public function __construct(
        private readonly TrashRepository $trash,
        private readonly EquipmentSetRepository $sets,
    ) {}

    /**
     * @throws SetNameAlreadyUsed
     * @throws ModelNotFoundException
     */
    public function handle(User $user, int $id): EquipmentSet
    {
        $set = $this->trash->findDeletedSet($user->id, $id) ?? throw new ModelNotFoundException;

        if ($this->sets->nameExists($set->character_id, $set->name)) {
            throw SetNameAlreadyUsed::forName($set->name);
        }

        $this->trash->restoreSet($set);

        return $set;
    }
}
