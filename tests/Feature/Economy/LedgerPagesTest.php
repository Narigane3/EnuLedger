<?php

namespace Tests\Feature\Economy;

use App\Actions\Sets\CreateEquipmentSet;
use App\Domain\Sets\EquipmentSetData;
use App\Models\Character;
use App\Models\EquipmentSet;
use App\Models\SetItem;
use App\Models\User;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LedgerPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ReferenceDataSeeder::class);
        $this->user = User::factory()->create();
    }

    private function makeSet(Character $character, string $name): EquipmentSet
    {
        return app(CreateEquipmentSet::class)->handle($character, new EquipmentSetData($name));
    }

    private function line(EquipmentSet $set, string $slug = 'hat'): SetItem
    {
        return $set->items()->whereHas('slot', fn ($q) => $q->where('slug', $slug))->orderBy('position')->firstOrFail();
    }

    /** @param array<string, mixed> $data */
    private function edit(SetItem $item, array $data): void
    {
        $this->actingAs($this->user)->patch(route('items.update', $item), $data)->assertSessionHasNoErrors();
    }

    /** One sold item (bought 100000, sold 120000 -> net -17600) and one bought item (50000). */
    private function fill(EquipmentSet $set): void
    {
        $hat = $this->line($set, 'hat');
        $this->edit($hat, ['status' => 'bought', 'purchase_price' => 100000]);
        $this->edit($hat, ['status' => 'for_sale', 'sale_price' => 120000]);
        $this->edit($hat, ['status' => 'sold']);

        $this->edit($this->line($set, 'cloak'), ['status' => 'bought', 'purchase_price' => 50000]);
    }

    public function test_set_page_exposes_its_ledger_and_item_tax_fields(): void
    {
        $set = $this->makeSet(Character::factory()->for($this->user)->create(), 'Stuff 80');
        $this->fill($set);
        $this->edit($this->line($set, 'boots'), ['status' => 'bought', 'purchase_price' => 10000]);
        $this->edit($this->line($set, 'boots'), ['status' => 'for_sale', 'sale_price' => 30000]);

        $this->actingAs($this->user)->get(route('sets.show', $set))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('sets/show')
                ->where('ledger.invested', 160000)
                ->where('ledger.realizedResale', 117600)
                ->where('ledger.theoreticalValue', 30000)
                ->where('ledger.taxesPaid', 3000)
                ->where('ledger.netCost', 160000 - 117600 + 600)
                ->where('ledger.projectedNetCost', 160000 - 117600 + 600 - 30000)
                ->where('ledger.soldCount', 1)
                ->where('ledger.forSaleCount', 1)
                ->has('items', 16, fn (Assert $item) => $item
                    ->has('taxRate')
                    ->has('taxPaid')
                    ->has('netResale')
                    ->etc()));
    }

    public function test_item_resource_exposes_tax_and_net_resale(): void
    {
        $set = $this->makeSet(Character::factory()->for($this->user)->create(), 'Stuff 80');
        $this->fill($set);
        $hatId = $this->line($set, 'hat')->id;

        $this->actingAs($this->user)->get(route('sets.show', $set))
            ->assertInertia(function (Assert $page) use ($hatId) {
                $hat = collect($page->toArray()['props']['items'])->firstWhere('id', $hatId);

                $this->assertSame(120000, $hat['salePrice']);
                $this->assertSame(2400, $hat['taxPaid']);
                $this->assertEquals(2, $hat['taxRate']);
                $this->assertSame(117600, $hat['netResale']);
            });
    }

    public function test_untouched_lines_have_no_net_resale_and_no_tax(): void
    {
        $set = $this->makeSet(Character::factory()->for($this->user)->create(), 'Stuff 80');

        $this->actingAs($this->user)->get(route('sets.show', $set))
            ->assertInertia(function (Assert $page) {
                foreach ($page->toArray()['props']['items'] as $item) {
                    $this->assertNull($item['netResale']);
                    $this->assertNull($item['taxRate']);
                    $this->assertSame(0, $item['taxPaid']);
                }
            });
    }

    public function test_character_page_exposes_the_total_and_one_ledger_per_set(): void
    {
        $character = Character::factory()->for($this->user)->create();
        $first = $this->makeSet($character, 'Stuff 80');
        $second = $this->makeSet($character, 'Stuff 100');
        $this->fill($first);
        $this->edit($this->line($second, 'belt'), ['status' => 'equipped', 'purchase_price' => 7000]);

        $this->actingAs($this->user)->get(route('characters.show', $character))
            ->assertOk()
            ->assertInertia(function (Assert $page) use ($first, $second) {
                $props = $page->toArray()['props'];

                $this->assertSame(157000, $props['ledger']['invested']);
                $this->assertSame(117600, $props['ledger']['realizedResale']);
                $this->assertSame(157000 - 117600, $props['ledger']['netCost']);

                $bySet = collect($props['setLedgers'])->keyBy('setId');
                $this->assertCount(2, $bySet);
                $this->assertSame(150000, $bySet[$first->id]['invested']);
                $this->assertSame(7000, $bySet[$second->id]['invested']);
                $this->assertSame(7000, $bySet[$second->id]['netCost']);
            });
    }

    public function test_dashboard_sums_my_characters_only_and_ignores_deleted_data(): void
    {
        $server = Character::factory()->create()->server_id;
        $a = Character::factory()->for($this->user)->create(['name' => 'Alpha', 'server_id' => $server]);
        $b = Character::factory()->for($this->user)->create(['name' => 'Bravo', 'server_id' => $server]);
        $setA = $this->makeSet($a, 'A1');
        $setB = $this->makeSet($b, 'B1');
        $this->fill($setA);
        $this->edit($this->line($setB, 'belt'), ['status' => 'equipped', 'purchase_price' => 7000]);

        // Soft-deleted set and soft-deleted line must not count.
        $deletedSet = $this->makeSet($a, 'Supprime');
        $this->edit($this->line($deletedSet, 'hat'), ['status' => 'bought', 'purchase_price' => 900000]);
        $deletedSet->delete();
        $this->line($setB, 'boots');
        $this->edit($this->line($setB, 'boots'), ['status' => 'bought', 'purchase_price' => 800000]);
        $this->line($setB, 'boots')->delete();

        // Another user's data must not leak.
        $stranger = User::factory()->create();
        $strangerSet = $this->makeSet(Character::factory()->for($stranger)->create(), 'Autre');
        $this->actingAs($stranger)->patch(route('items.update', $this->line($strangerSet)), ['status' => 'bought', 'purchase_price' => 5000000]);

        $this->actingAs($this->user)->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(function (Assert $page) use ($a, $b) {
                $props = $page->toArray()['props'];

                $this->assertSame(157000, $props['total']['invested']);
                $this->assertSame(117600, $props['total']['realizedResale']);
                $this->assertSame(157000 - 117600, $props['total']['netCost']);

                $this->assertCount(2, $props['characters']);
                $byId = collect($props['characters'])->keyBy('id');
                $this->assertSame(150000, $byId[$a->id]['ledger']['invested']);
                $this->assertSame(7000, $byId[$b->id]['ledger']['invested']);
                $this->assertSame('Alpha', $byId[$a->id]['name']);
            });
    }

    public function test_dashboard_without_character_is_all_zero(): void
    {
        $this->actingAs($this->user)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('total.netCost', 0)
                ->where('total.invested', 0)
                ->has('characters', 0));
    }
}
