<?php

namespace App\Http\Controllers\Import;

use App\Actions\Import\ImportStuff;
use App\Actions\Import\PreviewStuffImport;
use App\Domain\Sets\ItemStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Import\ImportStuffRequest;
use App\Http\Requests\Import\PreviewStuffImportRequest;
use App\Http\Resources\CharacterResource;
use App\Models\Character;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** HTTP adapter of the spreadsheet import: upload, preview (nothing is saved), confirm. */
class StuffImportController extends Controller
{
    public function create(Character $character): Response
    {
        Gate::authorize('update', $character);

        return Inertia::render('characters/import', [
            'character' => $this->character($character),
        ]);
    }

    public function preview(PreviewStuffImportRequest $request, Character $character, PreviewStuffImport $previewImport): Response
    {
        Gate::authorize('update', $character);

        $preview = $previewImport->handle($character, $request->content());

        return Inertia::render('characters/import-preview', [
            'character' => $this->character($character),
            ...$preview->toArray(),
            'statuses' => array_map(
                fn (ItemStatus $status) => ['value' => $status->value, 'label' => $this->statusLabel($status)],
                ItemStatus::cases(),
            ),
        ]);
    }

    public function store(ImportStuffRequest $request, Character $character, ImportStuff $importStuff): RedirectResponse
    {
        Gate::authorize('update', $character);

        $set = $importStuff->handle($character, $request->toData(), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Set imported.')]);

        return to_route('sets.show', $set);
    }

    /** @return array<string, mixed> */
    private function character(Character $character): array
    {
        return CharacterResource::make($character->load(['breedClass', 'server']))->resolve();
    }

    private function statusLabel(ItemStatus $status): string
    {
        return match ($status) {
            ItemStatus::ToBuy => 'À acheter',
            ItemStatus::Bought => 'Acheté',
            ItemStatus::Equipped => 'Équipé',
            ItemStatus::ForSale => 'En vente',
            ItemStatus::Sold => 'Vendu',
        };
    }
}
