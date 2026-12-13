<?php

namespace App\Http\Controllers\Sets;

use App\Actions\Economy\ComputeSetLedger;
use App\Actions\Sets\CreateEquipmentSet;
use App\Actions\Sets\DeleteEquipmentSet;
use App\Actions\Sets\ListTransferTargets;
use App\Actions\Sets\ShowEquipmentSet;
use App\Actions\Sets\UpdateEquipmentSet;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sets\StoreEquipmentSetRequest;
use App\Http\Requests\Sets\UpdateEquipmentSetRequest;
use App\Http\Resources\CharacterResource;
use App\Http\Resources\EquipmentSetResource;
use App\Http\Resources\SetItemResource;
use App\Models\Character;
use App\Models\EquipmentSet;
use App\Models\Slot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** HTTP adapter for equipment sets. No business logic here. */
class EquipmentSetController extends Controller
{
    public function store(
        StoreEquipmentSetRequest $request,
        Character $character,
        CreateEquipmentSet $createSet,
    ): RedirectResponse {
        Gate::authorize('update', $character);

        $set = $createSet->handle($character, $request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Set created.')]);

        return to_route('sets.show', $set);
    }

    public function show(EquipmentSet $equipmentSet, ShowEquipmentSet $showSet, ListTransferTargets $transferTargets, ComputeSetLedger $setLedger): Response
    {
        Gate::authorize('view', $equipmentSet);

        $page = $showSet->handle($equipmentSet);
        $equipmentSet->load(['character.breedClass', 'character.server']);

        return Inertia::render('sets/show', [
            'character' => CharacterResource::make($equipmentSet->character)->resolve(),
            'set' => EquipmentSetResource::make($equipmentSet)->resolve(),
            'items' => SetItemResource::collection($page['items'])->resolve(),
            'ledger' => $setLedger->handle($equipmentSet)->toArray(),
            'transferTargets' => $transferTargets->handle($equipmentSet)
                ->map(fn (EquipmentSet $target) => [
                    'id' => $target->id,
                    'name' => $target->name,
                    'characterId' => $target->character_id,
                    'characterName' => $target->character->name,
                ])->all(),
            'slots' => array_map(fn (array $entry) => $this->slotPayload($entry['slot'], $entry['free']), $page['slots']),
        ]);
    }

    public function update(
        UpdateEquipmentSetRequest $request,
        EquipmentSet $equipmentSet,
        UpdateEquipmentSet $updateSet,
    ): RedirectResponse {
        Gate::authorize('update', $equipmentSet);

        $updateSet->handle($equipmentSet, $request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Set updated.')]);

        return back();
    }

    public function destroy(EquipmentSet $equipmentSet, DeleteEquipmentSet $deleteSet): RedirectResponse
    {
        Gate::authorize('delete', $equipmentSet);

        $characterId = $equipmentSet->character_id;
        $deleteSet->handle($equipmentSet);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Set deleted.')]);

        return to_route('characters.show', $characterId);
    }

    /** @return array{id: int, name: string, slug: string, group: string, max: int, free: int} */
    private function slotPayload(Slot $slot, int $free): array
    {
        return [
            'id' => $slot->id,
            'name' => $slot->name,
            'slug' => $slot->slug,
            'group' => $slot->group,
            'max' => $slot->max_per_set,
            'free' => $free,
        ];
    }
}
