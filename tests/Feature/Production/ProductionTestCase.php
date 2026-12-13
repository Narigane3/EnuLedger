<?php

namespace Tests\Feature\Production;

use App\Models\CatalogItem;
use App\Models\CatalogType;
use App\Models\PriceObservation;
use App\Models\ProductionPlan;
use App\Models\Server;
use App\Models\StockLot;
use App\Models\User;
use Database\Factories\CatalogItemFactory;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

abstract class ProductionTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Server $server;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ReferenceDataSeeder::class);
        $this->user = User::factory()->create();
        $this->server = Server::query()->orderBy('id')->firstOrFail();
    }

    protected function type(string $name): CatalogType
    {
        return CatalogType::query()->firstOrCreate(['ankama_id' => abs(crc32($name)) % 100000], ['name' => $name]);
    }

    /** @param array<string, mixed> $overrides */
    protected function resource(int $ankamaId, string $name, array $overrides = []): CatalogItem
    {
        return CatalogItem::query()->where('category', 'resource')->where('ankama_id', $ankamaId)->first()
            ?? CatalogItemFactory::new()->create(array_merge([
                'ankama_id' => $ankamaId,
                'category' => 'resource',
                'name' => $name,
                'search_name' => Str::of($name)->ascii()->lower()->toString(),
                'level' => 1,
            ], $overrides));
    }

    /**
     * An equipment item with a recipe: 3 Blé (1001), 2 Fer (1002) and one consumable (9999, not in the catalogue).
     *
     * @param  array<string, mixed>  $overrides
     */
    protected function craftable(string $name = 'Anneau du Test', string $type = 'Anneau', array $overrides = [], bool $withConsumable = true): CatalogItem
    {
        $this->resource(1001, 'Blé');
        $this->resource(1002, 'Fer');

        $recipe = [
            ['item_ankama_id' => 1001, 'item_subtype' => 'resources', 'quantity' => 3],
            ['item_ankama_id' => 1002, 'item_subtype' => 'resources', 'quantity' => 2],
        ];
        if ($withConsumable) {
            $recipe[] = ['item_ankama_id' => 9999, 'item_subtype' => 'consumables', 'quantity' => 1];
        }

        return CatalogItemFactory::new()->create(array_merge([
            'ankama_id' => random_int(100000, 900000),
            'category' => 'equipment',
            'name' => $name,
            'search_name' => Str::of($name)->ascii()->lower()->toString(),
            'level' => 50,
            'catalog_type_id' => $this->type($type)->id,
            'recipe' => $recipe,
        ], $overrides));
    }

    protected function observe(string $key, int $unitPrice, ?User $user = null, ?Server $server = null, ?\DateTimeInterface $at = null): PriceObservation
    {
        return PriceObservation::factory()->create([
            'user_id' => ($user ?? $this->user)->id,
            'server_id' => ($server ?? $this->server)->id,
            'item_key' => $key,
            'lot_size' => 1,
            'lot_price' => $unitPrice,
            'unit_price' => $unitPrice,
            'observed_at' => $at ?? now(),
        ]);
    }

    protected function stock(string $key, int $quantity, int $unitCost, ?User $user = null, ?Server $server = null, ?\DateTimeInterface $at = null): StockLot
    {
        return StockLot::factory()->create([
            'user_id' => ($user ?? $this->user)->id,
            'server_id' => ($server ?? $this->server)->id,
            'item_key' => $key,
            'item_name' => $key,
            'quantity_initial' => $quantity,
            'quantity_remaining' => $quantity,
            'unit_cost' => $unitCost,
            'acquired_at' => $at ?? now(),
        ]);
    }

    protected function plan(CatalogItem $item, int $quantity = 1, ?User $user = null): ProductionPlan
    {
        $this->actingAs($user ?? $this->user)->post(route('production.plans.store'), [
            'catalog_item_id' => $item->id,
            'server_id' => $this->server->id,
            'quantity' => $quantity,
        ])->assertSessionHasNoErrors();

        return ProductionPlan::query()->latest('id')->firstOrFail();
    }

    /** Prices every ingredient of the standard recipe: Blé 100, Fer 200, consumable 50 (manual). */
    protected function priceEverything(ProductionPlan $plan): void
    {
        $this->observe('c:'.CatalogItem::where('ankama_id', 1001)->value('id'), 100);
        $this->observe('c:'.CatalogItem::where('ankama_id', 1002)->value('id'), 200);
        $consumable = $plan->lines()->where('ingredient_subtype', 'consumables')->first();
        $this->actingAs($this->user)->patch(route('production.plans.lines.update', [$plan, $consumable]), ['manual_unit_price' => '50'])->assertSessionHasNoErrors();
    }
}
