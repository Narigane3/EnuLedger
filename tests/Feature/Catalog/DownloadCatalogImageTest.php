<?php

namespace Tests\Feature\Catalog;

use App\Actions\Catalog\DownloadCatalogImage as DownloadCatalogImageAction;
use App\Infrastructure\Catalog\CatalogRateLimiter;
use App\Jobs\DownloadCatalogImage as DownloadCatalogImageJob;
use App\Models\CatalogItem;
use Database\Factories\CatalogItemFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DownloadCatalogImageTest extends TestCase
{
    use RefreshDatabase;

    private const URL = 'https://api.dofusdu.de/dofus3/v1/img/item/6007-64.png';

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Storage::fake('local');
        config([
            'catalog.images.disk' => 'local',
            'catalog.limiter.per_second' => 1000,
            'catalog.limiter.per_minute' => 1000,
            'catalog.limiter.per_hour' => 1000,
            'catalog.limiter.per_day' => 1000,
        ]);
    }

    private function item(array $attributes = []): CatalogItem
    {
        return CatalogItemFactory::new()->create(['ankama_id' => 44, 'image_url' => self::URL, ...$attributes]);
    }

    public function test_the_image_is_downloaded_once_and_stored_locally(): void
    {
        Http::fake([self::URL => Http::response('PNG-BYTES')]);
        $item = $this->item();
        $action = app(DownloadCatalogImageAction::class);

        $this->assertTrue($action->handle($item));
        $this->assertSame('catalog/images/equipment/other/equipment-44.png', $item->fresh()->image_path);
        Storage::disk('local')->assertExists('catalog/images/equipment/other/equipment-44.png');
        $this->assertSame('PNG-BYTES', Storage::disk('local')->get('catalog/images/equipment/other/equipment-44.png'));

        $this->assertTrue($action->handle($item->fresh()));
        Http::assertSentCount(1);
    }

    public function test_the_real_extension_of_the_url_is_kept(): void
    {
        Http::fake(['*' => Http::response('WEBP')]);
        $item = $this->item(['category' => 'resource', 'image_url' => 'https://api.dofusdu.de/dofus3/v1/img/item/1-64.webp']);

        app(DownloadCatalogImageAction::class)->handle($item);

        $this->assertSame('catalog/images/resource/other/resource-44.webp', $item->fresh()->image_path);
    }

    public function test_it_downloads_again_when_the_stored_file_has_disappeared(): void
    {
        Http::fake([self::URL => Http::response('PNG-BYTES')]);
        $item = $this->item(['image_path' => 'catalog/images/equipment/other/equipment-44.png']);

        app(DownloadCatalogImageAction::class)->handle($item);

        Http::assertSentCount(1);
        Storage::disk('local')->assertExists('catalog/images/equipment/other/equipment-44.png');
    }

    public function test_an_item_without_image_url_returns_false_and_sends_nothing(): void
    {
        Http::fake();
        $item = $this->item(['image_url' => null]);

        $this->assertFalse(app(DownloadCatalogImageAction::class)->handle($item));
        Http::assertNothingSent();
        $this->assertNull($item->fresh()->image_path);
    }

    public function test_the_job_stores_the_image_and_a_second_run_makes_no_request(): void
    {
        Http::fake([self::URL => Http::response('PNG-BYTES')]);
        $item = $this->item();

        (new DownloadCatalogImageJob($item->id))->handle(app(DownloadCatalogImageAction::class));
        (new DownloadCatalogImageJob($item->id))->handle(app(DownloadCatalogImageAction::class));

        Http::assertSentCount(1);
        $this->assertNotNull($item->fresh()->image_path);
    }

    public function test_the_job_is_released_when_the_rate_limit_is_reached(): void
    {
        Http::fake();
        app(CatalogRateLimiter::class)->suspendFor(30);
        $item = $this->item();

        $job = (new DownloadCatalogImageJob($item->id))->withFakeQueueInteractions();
        $job->handle(app(DownloadCatalogImageAction::class));

        $job->assertReleased(30);
        Http::assertNothingSent();
        $this->assertNull($item->fresh()->image_path);
    }

    public function test_the_job_is_released_when_the_api_is_unavailable(): void
    {
        Http::fake([self::URL => Http::response('boom', 503)]);
        $item = $this->item();

        $job = (new DownloadCatalogImageJob($item->id))->withFakeQueueInteractions();
        $job->handle(app(DownloadCatalogImageAction::class));
        $job->assertReleased(300);
    }

    public function test_the_job_ignores_an_unknown_item(): void
    {
        Http::fake();

        (new DownloadCatalogImageJob(999999))->handle(app(DownloadCatalogImageAction::class));

        Http::assertNothingSent();
        $this->assertTrue(true);
    }

    public function test_the_job_is_unique_per_item(): void
    {
        $this->assertSame('12', (new DownloadCatalogImageJob(12))->uniqueId());
    }
}
