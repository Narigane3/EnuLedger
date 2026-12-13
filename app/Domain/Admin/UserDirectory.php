<?php

namespace App\Domain\Admin;

use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

/** Port: user administration (roles are spatie/laravel-permission in the adapter). */
interface UserDirectory
{
    /** @return LengthAwarePaginator<int, User> users with roles and characters_count, newest first */
    public function paginate(?string $search, int $perPage = 25): LengthAwarePaginator;

    public function isAdmin(User $user): bool;

    public function adminCount(): int;

    /** Replaces the user's role by exactly one of admin|player. */
    public function setRole(User $user, string $role): void;

    public function delete(User $user): void;

    public function findByEmail(string $email): ?User;
}
