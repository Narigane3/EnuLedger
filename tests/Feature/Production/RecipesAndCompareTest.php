<?php

namespace Tests\Feature\Production;

use App\Models\CatalogItem;
use App\Models\ProductionPlan;
use App\Models\Server;
use Inertia\Testing\AssertableInertia as Assert;

class RecipesAndCompareTest extends ProductionTestCase
{
    public function test_recipes_are_browsed_with_filters_and_pagination_props(): void
    {
        $this->craftable('Anneau du Corbeau', 'Anneau', ['level' => 30]);
        $this->craftable('Cape Rôdeuse', 'Cape', ['level' => 80]);
        $this->craftable('Dofus Mystérieux', 'Dofus', ['level' => 100]);
        $this->craftable('Sans recette', 'Anneau', ['recipe' => null]);
        $this->craftable('Anneau désactivé', 'Anneau', ['is_active' => false]);

        $this->actingAs($this->user)->get(route('production.recipes.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('production/recipes')
                ->where('filters', ['profession' => null, 'q' => null, 'level_min' => null, 'level_max' => null])
                ->where('items.total', 3)
                ->where('items.current_page', 1)
                ->where('items.last_page', 1)
                ->where('items.per_page', 24)
                ->where('items.from', 1)
                ->where('items.to', 3)
                ->where('items.data.0.name', 'Anneau du Corbeau')
                ->where('items.data.0.level', 30)
                ->where('items.data.0.type', 'Anneau')
                ->where('items.data.0.profession', 'Bijoutier')
                ->where('items.data.0.ingredientsCount', 3)
                ->has('items.data.0.imageUrl')
                ->has('professions')
                ->has('servers'));
    }

    public function test_filters_by_profession_search_and_level(): void
    {
        $this->craftable('Anneau du Corbeau', 'Anneau', ['level' => 30]);
        $this->craftable('Amulette Rôdeuse', 'Amulette', ['level' => 80]);
        $this->craftable('Cape Rôdeuse', 'Cape', ['level' => 80]);
        $this->craftable('Dofus Mystérieux', 'Dofus', ['level' => 100]);

        $names = fn (array $query) => collect($this->actingAs($this->user)->get(route('production.recipes.index', $query))->viewData('page')['props']['items']['data'])->pluck('name')->all();

        $this->assertEqualsCanonicalizing(['Anneau du Corbeau', 'Amulette Rôdeuse'], $names(['profession' => 'bijoutier']));
        $this->assertSame(['Cape Rôdeuse'], $names(['profession' => 'tailleur']));
        $this->assertSame(['Dofus Mystérieux'], $names(['profession' => 'other']), 'unmapped types fall under "other"');
        $this->assertEqualsCanonicalizing(['Amulette Rôdeuse', 'Cape Rôdeuse'], $names(['q' => 'RODEUSE']), 'accents and case are ignored');
        $this->assertSame(['Cape Rôdeuse'], $names(['q' => 'rodeuse cape']));
        $this->assertSame(['Anneau du Corbeau'], $names(['level_max' => 50]));
        $this->assertEqualsCanonicalizing(['Amulette Rôdeuse', 'Cape Rôdeuse'], $names(['level_min' => 60, 'level_max' => 90]));
        $this->assertSame([], $names(['profession' => 'bijoutier', 'q' => 'zzz']));
    }

    public function test_invalid_filters_are_ignored(): void
    {
        $this->craftable('Anneau du Corbeau');

        $this->actingAs($this->user)->get(route('production.recipes.index', ['profession' => 'sorcier', 'level_min' => 'abc', 'level_max' => '9999', 'q' => '  ']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters', ['profession' => null, 'q' => null, 'level_min' => null, 'level_max' => null])
                ->where('items.total', 1));
    }

    public function test_the_recipe_list_is_paginated_by_24(): void
    {
        foreach (range(1, 30) as $i) {
            $this->craftable("Bague $i", 'Anneau', ['level' => $i]);
        }

        $this->actingAs($this->user)->get(route('production.recipes.index', ['page' => 2]))
            ->assertInertia(fn (Assert $page) => $page->where('items.current_page', 2)->where('items.last_page', 2)->where('items.total', 30)->has('items.data', 6)->where('items.from', 25)->where('items.to', 30));
    }

    public function test_professions_carry_their_recipe_counts(): void
    {
        $this->craftable('Anneau A', 'Anneau');
        $this->craftable('Anneau B', 'Anneau');
        $this->craftable('Cape A', 'Cape');
        $this->craftable('Dofus A', 'Dofus');

        $professions = collect($this->actingAs($this->user)->get(route('production.index'))->viewData('page')['props']['professions'])->keyBy('key');

        $this->assertSame(2, $professions['bijoutier']['recipesCount']);
        $this->assertSame(1, $professions['tailleur']['recipesCount']);
        $this->assertSame(0, $professions['cordonnier']['recipesCount']);
        $this->assertSame(1, $professions['other']['recipesCount']);
        $this->assertSame('Bijoutier', $professions['bijoutier']['name']);
    }

    public function test_compare_says_craft_when_cheaper_than_buying(): void
    {
        $item = $this->craftable(withConsumable: false);
        $this->observe('c:'.CatalogItem::where('ankama_id', 1001)->value('id'), 100);
        $this->observe('c:'.CatalogItem::where('ankama_id', 1002)->value('id'), 200);
        $this->observe('c:'.$item->id, 1500);

        $this->actingAs($this->user)->get(route('production.compare', ['catalogItem' => $item, 'server' => $this->server->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('production/compare')
                ->where('item.id', $item->id)
                ->where('item.hasRecipe', true)
                ->where('serverId', $this->server->id)
                ->where('craft.unitCost', 700)
                ->where('craft.incomplete', false)
                ->where('craft.missingCount', 0)
                ->where('buy.lastUnitPrice', 1500)
                ->where('buy.avgUnitPrice', 1500)
                ->whereType('buy.observedAt', 'string')
                ->where('verdict', 'craft')
                ->where('savings', 800)
                ->where('planId', null)
                ->has('servers'));
    }

    public function test_compare_says_buy_when_crafting_costs_more(): void
    {
        $item = $this->craftable(withConsumable: false);
        $this->observe('c:'.CatalogItem::where('ankama_id', 1001)->value('id'), 100);
        $this->observe('c:'.CatalogItem::where('ankama_id', 1002)->value('id'), 200);
        $this->observe('c:'.$item->id, 400);

        $this->actingAs($this->user)->get(route('production.compare', ['catalogItem' => $item, 'server' => $this->server->id]))
            ->assertInertia(fn (Assert $page) => $page->where('verdict', 'buy')->where('savings', -300));
    }

    public function test_compare_is_unknown_without_a_buy_price_or_with_missing_ingredient_prices(): void
    {
        $item = $this->craftable();
        $this->observe('c:'.CatalogItem::where('ankama_id', 1001)->value('id'), 100);

        $this->actingAs($this->user)->get(route('production.compare', ['catalogItem' => $item, 'server' => $this->server->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('verdict', 'unknown')
                ->where('savings', null)
                ->where('craft.unitCost', null)
                ->where('craft.incomplete', true)
                ->where('craft.missingCount', 2)
                ->where('buy.lastUnitPrice', null)
                ->where('buy.observedAt', null));
    }

    public function test_compare_reports_the_existing_planned_plan_and_uses_the_server_prices(): void
    {
        $item = $this->craftable(withConsumable: false);
        $plan = $this->plan($item);
        $other = Server::factory()->create();
        $this->observe('c:'.$item->id, 1000, server: $other);

        $this->actingAs($this->user)->get(route('production.compare', ['catalogItem' => $item, 'server' => $this->server->id]))
            ->assertInertia(fn (Assert $page) => $page->where('planId', $plan->id)->where('buy.lastUnitPrice', null));

        $this->actingAs($this->user)->get(route('production.compare', ['catalogItem' => $item, 'server' => $other->id]))
            ->assertInertia(fn (Assert $page) => $page->where('planId', null)->where('buy.lastUnitPrice', 1000));
    }

    public function test_compare_defaults_to_the_servers_the_user_traded_on_and_handles_items_without_recipe(): void
    {
        $item = $this->craftable('Sans recette', overrides: ['recipe' => null]);
        $other = Server::factory()->create();
        $this->observe('c:'.$item->id, 777, server: $other);

        $this->actingAs($this->user)->get(route('production.compare', $item))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('serverId', $other->id)
                ->where('item.hasRecipe', false)
                ->where('craft', null)
                ->where('buy.lastUnitPrice', 777)
                ->where('verdict', 'unknown'));
    }

    public function test_compare_requires_login_and_an_active_item(): void
    {
        $item = $this->craftable('Inactif', overrides: ['is_active' => false]);

        $this->get(route('production.compare', $item))->assertRedirect(route('login'));
        $this->actingAs($this->user)->get(route('production.compare', $item))->assertNotFound();
        $this->assertSame(0, ProductionPlan::count());
    }
}
