<?php

namespace App\Actions\Admin;

use App\Domain\Admin\Exceptions\CannotChangeOwnRole;
use App\Domain\Admin\Exceptions\LastAdminProtected;
use App\Domain\Admin\UserDirectory;
use App\Models\User;
use InvalidArgumentException;

class ChangeUserRole
{
    public const ROLES = ['admin', 'player'];

    public function __construct(private readonly UserDirectory $users) {}

    /**
     * @throws CannotChangeOwnRole
     * @throws LastAdminProtected
     */
    public function handle(User $actor, User $target, string $role): void
    {
        if (! in_array($role, self::ROLES, true)) {
            throw new InvalidArgumentException("Unknown role $role");
        }

        if ($actor->is($target)) {
            throw CannotChangeOwnRole::create();
        }

        if ($role !== 'admin' && $this->users->isAdmin($target) && $this->users->adminCount() <= 1) {
            throw LastAdminProtected::create();
        }

        $this->users->setRole($target, $role);
    }
}
