<?php

namespace Tests\Feature\Catalog;

use App\Actions\Catalog\SyncCatalog;
use App\Domain\Catalog\CatalogSource;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FakeCatalogSource;
use Tests\TestCase;

abstract class CatalogTestCase extends TestCase
{
    use RefreshDatabase;

    protected FakeCatalogSource $source;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ReferenceDataSeeder::class);
        $this->source = FakeCatalogSource::fromFixtures();
        $this->app->instance(CatalogSource::class, $this->source);
    }

    protected function sync(bool $force = false): void
    {
        app(SyncCatalog::class)->handle($force);
    }
}
