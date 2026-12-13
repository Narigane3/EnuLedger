<?php

namespace App\Http\Controllers\Sets;

use App\Actions\Economy\ComputeSetLedger;
use App\Actions\Stats\ComputeSetStats;
use App\Actions\Stats\ListSetSnapshots;
use App\Actions\Stats\SaveSetCharacteristics;
use App\Actions\Stats\UpdateSetStatsSettings;
use App\Domain\Stats\Ports\SetCharacteristicRepository;
use App\Domain\Stats\StatCatalog;
use App\Domain\Stats\StatsView;
use App\Domain\Stats\ValueMode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sets\SaveCharacteristicsRequest;
use App\Http\Requests\Sets\UpdateStatsSettingsRequest;
use App\Http\Resources\CharacterResource;
use App\Http\Resources\EquipmentSetResource;
use App\Http\Resources\SetCharacteristicResource;
use App\Models\EquipmentSet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** HTTP adapter for the statistics of a set. No business logic here. */
class SetStatsController extends Controller
{
    public function show(
        Request $request,
        EquipmentSet $equipmentSet,
        ComputeSetStats $computeStats,
        ListSetSnapshots $listSnapshots,
        SetCharacteristicRepository $characteristics,
        ComputeSetLedger $ledger,
    ): Response {
        Gate::authorize('view', $equipmentSet);

        $view = StatsView::tryFrom((string) $request->query('view')) ?? StatsView::tryFrom($equipmentSet->stats_view) ?? StatsView::Planned;
        $valueMode = ValueMode::tryFrom((string) $request->query('value_mode'));

        $equipmentSet->load(['character.breedClass', 'character.server']);

        return Inertia::render('sets/stats', [
            'character' => CharacterResource::make($equipmentSet->character)->resolve(),
            'set' => EquipmentSetResource::make($equipmentSet)->resolve(),
            'stats' => $computeStats->handle($equipmentSet, $view, $valueMode)->toArray(),
            'characteristics' => SetCharacteristicResource::collection(collect($characteristics->forSet($equipmentSet)))->resolve(),
            'snapshots' => $listSnapshots->handle($equipmentSet, $view),
            'statOptions' => ['groups' => collect(StatCatalog::groups())->mapWithKeys(fn (string $group) => [$group => StatCatalog::stats($group)])->all()],
            'ledger' => $ledger->handle($equipmentSet)->toArray(),
        ]);
    }

    public function updateSettings(
        UpdateStatsSettingsRequest $request,
        EquipmentSet $equipmentSet,
        UpdateSetStatsSettings $updateSettings,
    ): RedirectResponse {
        Gate::authorize('update', $equipmentSet);

        $updateSettings->handle($equipmentSet, $request->toChanges());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Statistics settings updated.')]);

        return back();
    }

    public function updateCharacteristics(
        SaveCharacteristicsRequest $request,
        EquipmentSet $equipmentSet,
        SaveSetCharacteristics $saveCharacteristics,
    ): RedirectResponse {
        Gate::authorize('update', $equipmentSet);

        $saveCharacteristics->handle($equipmentSet, $request->toInputs());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Characteristics saved.')]);

        return back();
    }
}
