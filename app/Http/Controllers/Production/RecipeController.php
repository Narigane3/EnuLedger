<?php

namespace App\Http\Controllers\Production;

use App\Actions\Production\BrowseRecipes;
use App\Domain\Production\ProfessionResolver;
use App\Http\Controllers\Controller;
use App\Http\Requests\Production\BrowseRecipesRequest;
use App\Models\CatalogItem;
use Inertia\Inertia;
use Inertia\Response;

class RecipeController extends Controller
{
    public function index(BrowseRecipesRequest $request, BrowseRecipes $browse, ProfessionResolver $resolver): Response
    {
        $page = $browse->handle($request->profession(), $request->search(), $request->levelMin(), $request->levelMax());

        return Inertia::render('production/recipes', [
            'filters' => [
                'profession' => $request->profession(),
                'q' => $request->search(),
                'level_min' => $request->levelMin(),
                'level_max' => $request->levelMax(),
            ],
            'items' => [
                'data' => $page->getCollection()->map(fn (CatalogItem $item) => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'level' => $item->level,
                    'type' => $item->type?->name,
                    'profession' => $resolver->forType($item->type?->name)['name'],
                    'imageUrl' => route('catalog.image', $item->id, false),
                    'ingredientsCount' => count($item->recipe ?? []),
                ])->values()->all(),
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
                'per_page' => $page->perPage(),
                'from' => $page->firstItem(),
                'to' => $page->lastItem(),
            ],
            'professions' => $browse->professions(),
            'servers' => ProductionController::servers(),
        ]);
    }
}
