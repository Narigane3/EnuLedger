<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Admin\UserDirectory;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Spatie\Permission\Models\Role;

class EloquentUserDirectory implements UserDirectory
{
    public function paginate(?string $search, int $perPage = 25): LengthAwarePaginator
    {
        return User::query()
            ->with('roles')
            ->withCount('characters')
            ->when($search !== null && $search !== '', function ($query) use ($search) {
                $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], (string) $search).'%';
                $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function isAdmin(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function adminCount(): int
    {
        return User::role('admin')->count();
    }

    public function setRole(User $user, string $role): void
    {
        $user->syncRoles([Role::findOrCreate($role, 'web')]);
    }

    public function delete(User $user): void
    {
        $user->delete();
    }

    public function findByEmail(string $email): ?User
    {
        return User::query()->where('email', $email)->first();
    }
}
