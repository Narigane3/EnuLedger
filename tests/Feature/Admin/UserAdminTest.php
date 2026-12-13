<?php

namespace Tests\Feature\Admin;

use App\Actions\Admin\ChangeUserRole;
use App\Actions\Admin\DeleteUser;
use App\Domain\Admin\Exceptions\LastAdminProtected;
use App\Models\Character;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

class UserAdminTest extends AdminTestCase
{
    public function test_the_list_exposes_roles_counts_and_flags(): void
    {
        $admin = $this->admin(['name' => 'Chef', 'email' => 'chef@example.com']);
        $player = $this->player(['name' => 'Joueur', 'email' => 'joueur@example.com']);
        Character::factory()->count(2)->for($player)->create();

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/users')
                ->has('users.data', 2)
                ->where('users.total', 2)
                ->where('filters.q', null)
                ->has('users.data.0', fn (Assert $row) => $row
                    ->where('name', 'Joueur')
                    ->where('roles', ['player'])
                    ->where('isSelf', false)
                    ->where('charactersCount', 2)
                    ->where('verified', true)
                    ->has('id')->has('email')->has('createdAt'))
                ->where('users.data.1.isSelf', true));
    }

    public function test_search_filters_by_name_or_email(): void
    {
        $admin = $this->admin();
        $this->player(['name' => 'Alice Martin', 'email' => 'alice@example.com']);
        $this->player(['name' => 'Bob', 'email' => 'bob@other.org']);

        $this->actingAs($admin)->get(route('admin.users.index', ['q' => 'other.org']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('users.data', 1)
                ->where('users.data.0.name', 'Bob')
                ->where('filters.q', 'other.org'));
    }

    public function test_an_admin_can_promote_and_demote_another_user(): void
    {
        $admin = $this->admin();
        $player = $this->player();

        $this->actingAs($admin)->patch(route('admin.users.role.update', $player), ['role' => 'admin'])
            ->assertRedirect();
        $this->assertTrue($player->fresh()->hasRole('admin'));
        $this->assertFalse($player->fresh()->hasRole('player'));

        $this->patch(route('admin.users.role.update', $player), ['role' => 'player'])->assertRedirect();
        $this->assertTrue($player->fresh()->hasRole('player'));
    }

    public function test_an_unknown_role_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->patch(route('admin.users.role.update', $this->player()), ['role' => 'superuser'])
            ->assertSessionHasErrors('role');
    }

    public function test_an_admin_cannot_change_their_own_role(): void
    {
        $admin = $this->admin();
        $this->admin();

        $this->actingAs($admin)->patch(route('admin.users.role.update', $admin), ['role' => 'player'])
            ->assertSessionHasErrors('role');

        $this->assertTrue($admin->fresh()->hasRole('admin'));
    }

    public function test_an_admin_cannot_delete_themselves(): void
    {
        $admin = $this->admin();
        $this->admin();

        $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))->assertSessionHasErrors('user');

        $this->assertNotNull($admin->fresh());
    }

    public function test_an_admin_can_delete_a_player_with_their_data(): void
    {
        $admin = $this->admin();
        $player = $this->player();
        $character = Character::factory()->for($player)->create();

        $this->actingAs($admin)->delete(route('admin.users.destroy', $player))->assertRedirect();

        $this->assertNull(User::find($player->id));
        $this->assertNull(Character::withTrashed()->find($character->id));
    }

    public function test_the_last_admin_is_protected_at_the_use_case_level(): void
    {
        $onlyAdmin = $this->admin();
        $actor = $this->player();

        try {
            app(ChangeUserRole::class)->handle($actor, $onlyAdmin, 'player');
            $this->fail('The last admin must not be demoted.');
        } catch (LastAdminProtected $e) {
            $this->assertSame('role', $e->field());
        }

        $this->expectException(LastAdminProtected::class);
        app(DeleteUser::class)->handle($actor, $onlyAdmin);
    }

    public function test_an_admin_can_be_demoted_when_another_admin_exists(): void
    {
        $first = $this->admin();
        $second = $this->admin();

        app(ChangeUserRole::class)->handle($second, $first, 'player');

        $this->assertTrue($first->fresh()->hasRole('player'));
        $this->assertSame(1, User::role('admin')->count());
    }
}
