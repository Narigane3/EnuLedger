<?php

namespace App\Actions\Admin;

use App\Domain\Admin\Exceptions\LastAdminProtected;
use App\Domain\Admin\UserDirectory;
use App\Models\User;

/** Console use case (user:make-admin): no acting user, so only the last-admin rule applies. */
class GrantAdminRole
{
    public function __construct(private readonly UserDirectory $users) {}

    public function find(string $email): ?User
    {
        return $this->users->findByEmail($email);
    }

    public function grant(User $user): void
    {
        $this->users->setRole($user, 'admin');
    }

    /** @throws LastAdminProtected */
    public function revoke(User $user): void
    {
        if ($this->users->isAdmin($user) && $this->users->adminCount() <= 1) {
            throw LastAdminProtected::create();
        }

        $this->users->setRole($user, 'player');
    }
}
