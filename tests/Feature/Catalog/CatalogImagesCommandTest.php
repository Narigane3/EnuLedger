<?php

namespace Tests\Feature\Catalog;

use App\Models\CatalogItem;
use Database\Factories\CatalogItemFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogImagesCommandTest extends TestCase
{
    use RefreshDatabase;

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
        Http::fake(['*' => Http::response('png-bytes')]);
    }

    private function item(int $id, int $level, bool $withUrl = true): CatalogItem
    {
        return CatalogItemFactory::new()->create([
            'ankama_id' => $id,
            'level' => $level,
            'image_url' => $withUrl ? "https://api.dofusdu.de/dofus3/v1/img/item/$id-64.png" : null,
            'image_path' => null,
        ]);
    }

    public function test_it_downloads_missing_images_and_skips_stored_ones(): void
    {
        $a = $this->item(1, 10);
        $b = $this->item(2, 20);
        $this->item(3, 30, withUrl: false);

        $this->artisan('catalog:images')->assertSuccessful();

        $this->assertNotNull($a->fresh()->image_path);
        $this->assertNotNull($b->fresh()->image_path);
        Http::assertSentCount(2);

        $this->artisan('catalog:images')->assertSuccessful();
        Http::assertSentCount(2);
    }

    public function test_it_filters_by_level_and_limit(): void
    {
        $low = $this->item(1, 10);
        $mid = $this->item(2, 50);
        $this->item(3, 90);

        $this->artisan('catalog:images --min-level=40 --max-level=60')->assertSuccessful();

        $this->assertNull($low->fresh()->image_path);
        $this->assertNotNull($mid->fresh()->image_path);

        $this->artisan('catalog:images --limit=1')->assertSuccessful();
        $this->assertSame(1, CatalogItem::query()->whereNull('image_path')->count());
    }
}
