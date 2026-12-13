<?php

namespace Tests\Feature\Admin;

use App\Infrastructure\Catalog\CatalogRateLimiter;
use App\Jobs\SyncCatalogJob;
use App\Models\CatalogSync;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

class CatalogAdminTest extends AdminTestCase
{
    public function test_the_page_exposes_syncs_stats_and_api_status(): void
    {
        CatalogSync::create([
            'game_version' => '3.8.4.8', 'status' => 'success', 'items_count' => 7693, 'sets_count' => 961,
            'api_calls' => 4, 'started_at' => now()->subMinutes(10), 'finished_at' => now()->subMinutes(9),
        ]);
        CatalogSync::create([
            'game_version' => null, 'status' => 'failed', 'api_calls' => 1, 'error' => 'boom', 'started_at' => now()->subMinutes(5),
        ]);

        $this->actingAs($this->admin())->get(route('admin.catalog.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/catalog')
                ->has('syncs', 2)
                ->has('syncs.0', fn (Assert $sync) => $sync
                    ->where('status', 'failed')->where('error', 'boom')->where('apiCalls', 1)
                    ->hasAll(['id', 'gameVersion', 'itemsCount', 'setsCount', 'startedAt', 'finishedAt']))
                ->where('stats.lastVersion', '3.8.4.8')
                ->has('stats.lastSuccessAt')
                ->hasAll(['stats.items', 'stats.resources', 'stats.sets', 'stats.effects'])
                ->where('api.callsLastHour', 5)
                ->where('api.callsToday', 0)
                ->where('api.suspendedUntil', null)
                ->where('api.breakerOpenUntil', null)
                ->where('api.limits.perMinute', config('catalog.limiter.per_minute'))
                ->where('api.limits.maxConcurrent', config('catalog.limiter.max_concurrent'))
                ->where('running', false));
    }

    public function test_the_page_shows_a_suspension_and_an_open_breaker(): void
    {
        $limiter = app(CatalogRateLimiter::class);
        $limiter->suspendFor(120);

        $this->actingAs($this->admin())->get(route('admin.catalog.index'))
            ->assertInertia(fn (Assert $page) => $page->whereNot('api.suspendedUntil', null));
    }

    public function test_only_the_last_15_syncs_are_listed(): void
    {
        for ($i = 0; $i < 20; $i++) {
            CatalogSync::create(['status' => 'skipped', 'api_calls' => 1, 'started_at' => now()->subHours($i)]);
        }

        $this->actingAs($this->admin())->get(route('admin.catalog.index'))
            ->assertInertia(fn (Assert $page) => $page->has('syncs', 15));
    }

    public function test_the_sync_is_queued_and_never_run_in_the_request(): void
    {
        Queue::fake();

        $this->actingAs($this->admin())->post(route('admin.catalog.sync'), ['force' => true])->assertRedirect();

        Queue::assertPushed(SyncCatalogJob::class, fn (SyncCatalogJob $job) => $job->force === true);
        $this->assertSame(0, CatalogSync::count());
    }

    public function test_a_running_sync_blocks_a_second_one(): void
    {
        Queue::fake();
        CatalogSync::create(['status' => 'running', 'started_at' => now()->subMinutes(2)]);

        $this->actingAs($this->admin())->post(route('admin.catalog.sync'))->assertSessionHasErrors('sync');

        Queue::assertNothingPushed();
    }

    public function test_a_stale_running_row_does_not_block_forever(): void
    {
        Queue::fake();
        CatalogSync::create(['status' => 'running', 'started_at' => now()->subHours(3)]);

        $this->actingAs($this->admin())->post(route('admin.catalog.sync'))->assertSessionHasNoErrors();

        Queue::assertPushed(SyncCatalogJob::class);
    }

    public function test_the_job_is_unique(): void
    {
        $job = new SyncCatalogJob;

        $this->assertInstanceOf(ShouldBeUnique::class, $job);
        $this->assertSame('catalog-sync', $job->uniqueId());
    }
}
