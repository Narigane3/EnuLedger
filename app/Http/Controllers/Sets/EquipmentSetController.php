<?php

namespace App\Http\Controllers\Sets;

use App\Actions\Economy\ComputeSetLedger;
use App\Actions\Sets\CreateEquipmentSet;
use App\Actions\Sets\DeleteEquipmentSet;
use App\Actions\Sets\ListTransferTargets;
use App\Actions\Sets\ShowEquipmentSet;
use App\Actions\Sets\UpdateEquipmentSet;
use App\Actions\Stats\ComputeSetStats;
use App\Domain\Stats\ConstraintResult;
use App\Domain\Stats\ConstraintStatus;
use App\Domain\Stats\ItemConstraints;
use App\Domain\Stats\SetStats;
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

    public function show(EquipmentSet $equipmentSet, ShowEquipmentSet $showSet, ListTransferTargets $transferTargets, ComputeSetLedger $setLedger, ComputeSetStats $computeStats): Response
    {
        Gate::authorize('view', $equipmentSet);

        $page = $showSet->handle($equipmentSet);
        $equipmentSet->load(['character.breedClass', 'character.server']);
        $stats = $computeStats->handle($equipmentSet);

        return Inertia::render('sets/show', [
            'character' => CharacterResource::make($equipmentSet->character)->resolve(),
            'set' => EquipmentSetResource::make($equipmentSet)->resolve(),
            'items' => SetItemResource::collection($page['items'])->resolve(),
            'ledger' => $setLedger->handle($equipmentSet)->toArray(),
            'statsSummary' => $this->statsSummary($stats),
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

    /**
     * Level and constraint alerts shown on the set page (only the constraints that are not satisfied).
     *
     * @return array{requiredLevel: int, referenceLevel: int, failing: int, constraints: list<array{itemId: int, results: list<array<string, mixed>>}>}
     */
    private function statsSummary(SetStats $stats): array
    {
        $constraints = [];

        /** @var ItemConstraints $item */
        foreach ($stats->constraints as $item) {
            $results = array_values(array_filter(
                $item->results,
                fn (ConstraintResult $r) => $r->status !== ConstraintStatus::Ok,
            ));

            if ($results !== []) {
                $constraints[] = ['itemId' => $item->setItemId, 'results' => array_map(fn (ConstraintResult $r) => $r->toArray(), $results)];
            }
        }

        return [
            'requiredLevel' => $stats->level['required'],
            'referenceLevel' => $stats->level['reference'],
            'failing' => $stats->failing(),
            'constraints' => $constraints,
        ];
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
