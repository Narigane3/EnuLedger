<?php

namespace Tests\Feature\Admin;

use App\Models\User;

class MakeAdminCommandTest extends AdminTestCase
{
    public function test_it_grants_the_admin_role(): void
    {
        $user = $this->player(['email' => 'futur@example.com']);

        $this->artisan('user:make-admin', ['email' => 'futur@example.com'])
            ->expectsOutputToContain('administrateur')
            ->assertSuccessful();

        $this->assertTrue($user->fresh()->hasRole('admin'));
        $this->assertFalse($user->fresh()->hasRole('player'));
    }

    public function test_it_revokes_the_admin_role_when_another_admin_exists(): void
    {
        $this->admin();
        $user = $this->admin(['email' => 'ancien@example.com']);

        $this->artisan('user:make-admin', ['email' => 'ancien@example.com', '--revoke' => true])->assertSuccessful();

        $this->assertTrue($user->fresh()->hasRole('player'));
    }

    public function test_it_refuses_to_revoke_the_last_admin(): void
    {
        $user = $this->admin(['email' => 'seul@example.com']);

        $this->artisan('user:make-admin', ['email' => 'seul@example.com', '--revoke' => true])->assertFailed();

        $this->assertTrue($user->fresh()->hasRole('admin'));
        $this->assertSame(1, User::role('admin')->count());
    }

    public function test_it_fails_for_an_unknown_email(): void
    {
        $this->artisan('user:make-admin', ['email' => 'inconnu@example.com'])->assertFailed();
    }
}
