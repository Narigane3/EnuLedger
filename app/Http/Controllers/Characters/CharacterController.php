<?php

namespace App\Http\Controllers\Characters;

use App\Actions\Characters\CreateCharacter;
use App\Actions\Characters\DeleteCharacter;
use App\Actions\Characters\ListCharacters;
use App\Actions\Characters\UpdateCharacter;
use App\Actions\Economy\ComputeCharacterLedger;
use App\Actions\References\ListCharacterReferences;
use App\Actions\Sets\ListEquipmentSets;
use App\Http\Controllers\Controller;
use App\Http\Requests\Characters\StoreCharacterRequest;
use App\Http\Requests\Characters\UpdateCharacterRequest;
use App\Http\Resources\CharacterResource;
use App\Http\Resources\EquipmentSetResource;
use App\Models\Character;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * HTTP adapter: authorises, calls one action, shapes the response. No business logic here.
 */
class CharacterController extends Controller
{
    public function index(Request $request, ListCharacters $listCharacters): Response
    {
        return Inertia::render('characters/index', [
            'characters' => CharacterResource::collection($listCharacters->handle($request->user()))->resolve(),
        ]);
    }

    public function create(ListCharacterReferences $references): Response
    {
        return Inertia::render('characters/create', $references->handle());
    }

    public function store(StoreCharacterRequest $request, CreateCharacter $createCharacter): RedirectResponse
    {
        $character = $createCharacter->handle($request->user(), $request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Character created.')]);

        return to_route('characters.show', $character);
    }

    public function show(Character $character, ListEquipmentSets $listSets, ComputeCharacterLedger $characterLedger): Response
    {
        Gate::authorize('view', $character);

        $ledger = $characterLedger->handle($character);

        return Inertia::render('characters/show', [
            'character' => CharacterResource::make($character->load(['breedClass', 'server']))->resolve(),
            'sets' => EquipmentSetResource::collection($listSets->handle($character))->resolve(),
            'ledger' => $ledger['total']->toArray(),
            'setLedgers' => collect($ledger['sets'])->map(fn ($totals, $setId) => ['setId' => $setId, ...$totals->toArray()])->values()->all(),
        ]);
    }

    public function edit(Character $character, ListCharacterReferences $references): Response
    {
        Gate::authorize('update', $character);

        return Inertia::render('characters/edit', [
            'character' => CharacterResource::make($character->load(['breedClass', 'server']))->resolve(),
            ...$references->handle(),
        ]);
    }

    public function update(
        UpdateCharacterRequest $request,
        Character $character,
        UpdateCharacter $updateCharacter,
    ): RedirectResponse {
        Gate::authorize('update', $character);

        $updateCharacter->handle($character, $request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Character updated.')]);

        return to_route('characters.show', $character);
    }

    public function destroy(Character $character, DeleteCharacter $deleteCharacter): RedirectResponse
    {
        Gate::authorize('delete', $character);

        $deleteCharacter->handle($character);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Character deleted.')]);

        return to_route('characters.index');
    }
}
