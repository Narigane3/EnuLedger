<?php

namespace App\Actions\Admin;

use App\Domain\Admin\Exceptions\CannotDeleteSelf;
use App\Domain\Admin\Exceptions\LastAdminProtected;
use App\Domain\Admin\UserDirectory;
use App\Models\User;

class DeleteUser
{
    public function __construct(private readonly UserDirectory $users) {}

    /**
     * Deletes the account with everything it owns (database cascade).
     *
     * @throws CannotDeleteSelf
     * @throws LastAdminProtected
     */
    public function handle(User $actor, User $target): void
    {
        if ($actor->is($target)) {
            throw CannotDeleteSelf::create();
        }

        if ($this->users->isAdmin($target) && $this->users->adminCount() <= 1) {
            throw LastAdminProtected::create();
        }

        $this->users->delete($target);
    }
}
