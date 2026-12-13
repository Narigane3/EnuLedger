<?php

namespace Tests\Feature\Economy;

use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProfitabilitySettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_settings_page_exposes_the_profitability_defaults(): void
    {
        $this->actingAs(User::factory()->create())->get(route('economy.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/economy')
                ->where('hdvTaxRate', 2)
                ->where('profitability.greenPercent', 10)
                ->where('profitability.amberPercent', 0)
                ->where('profitability.staleDays', 14));
    }

    public function test_the_profitability_settings_are_saved_with_the_tax_rate(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch(route('economy.update'), [
            'hdv_tax_rate' => '3',
            'profit_green_percent' => 25,
            'profit_amber_percent' => 5,
            'price_stale_days' => 30,
        ])->assertSessionHasNoErrors();

        $row = UserSetting::where('user_id', $user->id)->firstOrFail();
        $this->assertEquals(3, $row->hdv_tax_rate);
        $this->assertSame(25, $row->profit_green_percent);
        $this->assertSame(5, $row->profit_amber_percent);
        $this->assertSame(30, $row->price_stale_days);

        $this->actingAs($user)->get(route('economy.edit'))
            ->assertInertia(fn (Assert $page) => $page->where('profitability.greenPercent', 25)->where('profitability.staleDays', 30));
    }

    public function test_sending_only_the_tax_rate_keeps_the_profitability_settings(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->patch(route('economy.update'), ['hdv_tax_rate' => 2, 'profit_green_percent' => 40, 'profit_amber_percent' => 10, 'price_stale_days' => 7]);

        $this->actingAs($user)->patch(route('economy.update'), ['hdv_tax_rate' => 4])->assertSessionHasNoErrors();

        $row = UserSetting::where('user_id', $user->id)->firstOrFail();
        $this->assertEquals(4, $row->hdv_tax_rate);
        $this->assertSame(40, $row->profit_green_percent);
        $this->assertSame(7, $row->price_stale_days);
    }

    public function test_the_amber_threshold_cannot_exceed_the_green_one(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch(route('economy.update'), ['hdv_tax_rate' => 7, 'profit_green_percent' => 10, 'profit_amber_percent' => 20])
            ->assertSessionHasErrors('profit_amber_percent');

        // A refused form changes nothing, not even the tax rate sent with it.
        $this->assertNull(UserSetting::where('user_id', $user->id)->first());

        // The same check applies against the value already saved when only one threshold is sent.
        $this->actingAs($user)->patch(route('economy.update'), ['hdv_tax_rate' => 2, 'profit_green_percent' => 30, 'profit_amber_percent' => 10]);
        $this->actingAs($user)->patch(route('economy.update'), ['hdv_tax_rate' => 2, 'profit_green_percent' => 5])
            ->assertSessionHasErrors('profit_amber_percent');
        $this->assertSame(30, UserSetting::where('user_id', $user->id)->value('profit_green_percent'));
    }

    public function test_the_ranges_are_validated(): void
    {
        $user = User::factory()->create();

        foreach ([
            ['profit_green_percent' => -1], ['profit_green_percent' => 1001], ['profit_green_percent' => 'abc'],
            ['profit_amber_percent' => -101], ['profit_amber_percent' => 1001],
            ['price_stale_days' => 0], ['price_stale_days' => 366],
        ] as $invalid) {
            $this->actingAs($user)->patch(route('economy.update'), ['hdv_tax_rate' => 2, ...$invalid])
                ->assertSessionHasErrors(array_key_first($invalid));
        }

        $this->actingAs($user)->patch(route('economy.update'), ['hdv_tax_rate' => 2, 'profit_green_percent' => 1000, 'profit_amber_percent' => -100, 'price_stale_days' => 365])
            ->assertSessionHasNoErrors();
    }

    public function test_the_settings_are_per_user(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();

        $this->actingAs($alice)->patch(route('economy.update'), ['hdv_tax_rate' => 2, 'profit_green_percent' => 50, 'profit_amber_percent' => 20, 'price_stale_days' => 3]);

        $this->actingAs($bob)->get(route('economy.edit'))
            ->assertInertia(fn (Assert $page) => $page->where('profitability.greenPercent', 10)->where('profitability.staleDays', 14));
    }
}
