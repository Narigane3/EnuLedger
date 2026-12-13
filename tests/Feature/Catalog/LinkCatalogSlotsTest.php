<?php

namespace Tests\Feature\Catalog;

use App\Models\CatalogItem;
use App\Models\CatalogType;
use Database\Factories\CatalogItemFactory;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LinkCatalogSlotsTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeding_repairs_a_catalogue_synced_before_the_slots_existed(): void
    {
        $type = CatalogType::query()->create(['ankama_id' => 27, 'name' => 'Chapeau']);
        $hat = CatalogItemFactory::new()->create(['catalog_type_id' => $type->id, 'slot_id' => null]);
        $other = CatalogItemFactory::new()->create(['catalog_type_id' => null, 'slot_id' => null]);

        $this->seed(ReferenceDataSeeder::class);

        $this->assertNotNull($hat->fresh()->slot_id);
        $this->assertSame('hat', $hat->fresh()->slot->slug);
        $this->assertNull($other->fresh()->slot_id);
        $this->assertNotNull(CatalogItem::query()->find($hat->id)->slot_id);
    }
}
