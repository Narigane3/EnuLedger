<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\ChangeUserRole;
use App\Actions\Admin\DeleteUser;
use App\Actions\Admin\ListUsers;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserRoleRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** HTTP adapter for user administration (the `role:admin` middleware guards the routes). */
class UserController extends Controller
{
    public function index(Request $request, ListUsers $listUsers): Response
    {
        $search = trim((string) $request->query('q', ''));
        $users = $listUsers->handle($search === '' ? null : $search);

        return Inertia::render('admin/users', [
            'users' => [
                'data' => $users->getCollection()->map(fn (User $user) => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'roles' => $user->roles->pluck('name')->values()->all(),
                    'isSelf' => $user->is($request->user()),
                    'charactersCount' => (int) $user->getAttribute('characters_count'),
                    'createdAt' => $user->created_at?->toIso8601String(),
                    'verified' => $user->email_verified_at !== null,
                ])->values()->all(),
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'total' => $users->total(),
                'per_page' => $users->perPage(),
                'from' => $users->firstItem(),
                'to' => $users->lastItem(),
            ],
            'filters' => ['q' => $search === '' ? null : $search],
        ]);
    }

    public function updateRole(UpdateUserRoleRequest $request, User $user, ChangeUserRole $changeRole): RedirectResponse
    {
        $changeRole->handle($request->user(), $user, $request->role());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Role updated.')]);

        return back();
    }

    public function destroy(Request $request, User $user, DeleteUser $deleteUser): RedirectResponse
    {
        $deleteUser->handle($request->user(), $user);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User deleted.')]);

        return back();
    }
}
