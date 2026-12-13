<?php

namespace Tests\Feature\Economy;

use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EconomySettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('economy.edit'))->assertRedirect(route('login'));
        $this->patch(route('economy.update'), ['hdv_tax_rate' => 3])->assertRedirect(route('login'));
    }

    public function test_the_default_rate_is_two_percent(): void
    {
        $this->actingAs(User::factory()->create())->get(route('economy.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/economy')
                ->where('hdvTaxRate', 2));
    }

    public function test_the_rate_can_be_saved_with_a_dot_or_a_comma(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch(route('economy.update'), ['hdv_tax_rate' => '2.5'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('economy.edit'));
        $this->assertEquals(2.5, UserSetting::where('user_id', $user->id)->value('hdv_tax_rate'));

        $this->actingAs($user)->patch(route('economy.update'), ['hdv_tax_rate' => '3,25'])->assertSessionHasNoErrors();
        $this->assertEquals(3.25, UserSetting::where('user_id', $user->id)->value('hdv_tax_rate'));
        $this->assertSame(1, UserSetting::where('user_id', $user->id)->count());

        $this->actingAs($user)->get(route('economy.edit'))
            ->assertInertia(fn (Assert $page) => $page->where('hdvTaxRate', 3.25));
    }

    public function test_zero_and_one_hundred_are_accepted(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch(route('economy.update'), ['hdv_tax_rate' => 0])->assertSessionHasNoErrors();
        $this->actingAs($user)->patch(route('economy.update'), ['hdv_tax_rate' => 100])->assertSessionHasNoErrors();
    }

    public function test_the_rate_is_validated(): void
    {
        $user = User::factory()->create();

        foreach (['-1', '100.5', 'abc', '', '2.555'] as $invalid) {
            $this->actingAs($user)->patch(route('economy.update'), ['hdv_tax_rate' => $invalid])
                ->assertSessionHasErrors('hdv_tax_rate');
        }

        $this->assertSame(0, UserSetting::count());
    }

    public function test_settings_are_isolated_per_user(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();

        $this->actingAs($alice)->patch(route('economy.update'), ['hdv_tax_rate' => 4]);

        $this->actingAs($bob)->get(route('economy.edit'))
            ->assertInertia(fn (Assert $page) => $page->where('hdvTaxRate', 2));
        $this->actingAs($alice)->get(route('economy.edit'))
            ->assertInertia(fn (Assert $page) => $page->where('hdvTaxRate', 4));
    }
}
