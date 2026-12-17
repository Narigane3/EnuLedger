<?php

namespace Tests\Feature\Admin;

class HorizonAccessTest extends AdminTestCase
{
    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/horizon')->assertRedirect(route('login'));
    }

    public function test_a_player_cannot_open_the_dashboard(): void
    {
        $this->actingAs($this->player())->get('/horizon')->assertForbidden();
    }

    public function test_an_admin_can_open_the_dashboard(): void
    {
        $this->actingAs($this->admin())->get('/horizon')->assertOk();
    }

    public function test_the_dashboard_stays_admin_only_in_the_local_environment(): void
    {
        $this->app['env'] = 'local';

        $this->actingAs($this->player())->get('/horizon')->assertForbidden();
    }
}
