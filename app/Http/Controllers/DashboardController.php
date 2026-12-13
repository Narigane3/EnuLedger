<?php

namespace App\Http\Controllers;

use App\Actions\Characters\ListCharacters;
use App\Actions\Economy\ComputeAccountLedger;
use App\Domain\Economy\LedgerTotals;
use App\Models\Character;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ListCharacters $listCharacters, ComputeAccountLedger $accountLedger): Response
    {
        $user = $request->user();
        $ledger = $accountLedger->handle($user);

        return Inertia::render('dashboard', [
            'total' => $ledger['total']->toArray(),
            'characters' => $listCharacters->handle($user)->map(fn (Character $character) => [
                'id' => $character->id,
                'name' => $character->name,
                'breedClass' => $character->breedClass->name,
                'server' => $character->server->name,
                'ledger' => ($ledger['characters'][$character->id] ?? new LedgerTotals)->toArray(),
            ])->values()->all(),
        ]);
    }
}
