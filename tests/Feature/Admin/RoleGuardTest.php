<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Database\Seeders\RolesSeeder;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;

class RoleGuardTest extends AdminTestCase
{
    /** @return array<string, array{string}> */
    public static function adminPages(): array
    {
        return [
            'users' => ['admin.users.index'],
            'referentials' => ['admin.referentials.index'],
            'catalog' => ['admin.catalog.index'],
        ];
    }

    #[DataProvider('adminPages')]
    public function test_guests_are_redirected_to_login(string $route): void
    {
        $this->get(route($route))->assertRedirect(route('login'));
    }

    #[DataProvider('adminPages')]
    public function test_players_and_users_without_role_get_403(string $route): void
    {
        $this->actingAs($this->player())->get(route($route))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route($route))->assertForbidden();
    }

    #[DataProvider('adminPages')]
    public function test_admins_can_open_the_admin_pages(string $route): void
    {
        $this->actingAs($this->admin())->get(route($route))->assertOk();
    }

    public function test_every_admin_write_action_is_forbidden_to_players(): void
    {
        $player = $this->player();
        $other = $this->player();
        $this->actingAs($player);

        $this->patch(route('admin.users.role.update', $other), ['role' => 'admin'])->assertForbidden();
        $this->delete(route('admin.users.destroy', $other))->assertForbidden();
        $this->post(route('admin.referentials.store', 'servers'), ['name' => 'Nouveau'])->assertForbidden();
        $this->post(route('admin.catalog.sync'))->assertForbidden();

        $this->assertFalse($other->fresh()->hasRole('admin'));
    }

    public function test_the_shared_auth_user_exposes_is_admin(): void
    {
        $this->actingAs($this->admin())->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('auth.user.isAdmin', true));

        $this->actingAs($this->player())->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('auth.user.isAdmin', false));
    }

    public function test_new_registered_users_are_players(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Nouveau',
            'email' => 'nouveau@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $user = User::where('email', 'nouveau@example.com')->firstOrFail();

        $this->assertTrue($user->hasRole('player'));
        $this->assertFalse($user->hasRole('admin'));
    }

    public function test_the_roles_seeder_is_idempotent(): void
    {
        $this->seed(RolesSeeder::class);
        $this->seed(RolesSeeder::class);

        $this->assertSame(2, Role::count());
        $this->assertEqualsCanonicalizing(['admin', 'player'], Role::pluck('name')->all());
    }
}
