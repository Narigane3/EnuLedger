<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Economy\GetHdvTaxRate;
use App\Actions\Economy\UpdateHdvTaxRate;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\EconomySettingsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EconomyController extends Controller
{
    public function edit(Request $request, GetHdvTaxRate $getRate): Response
    {
        return Inertia::render('settings/economy', [
            'hdvTaxRate' => $getRate->handle($request->user()),
        ]);
    }

    public function update(EconomySettingsRequest $request, UpdateHdvTaxRate $updateRate): RedirectResponse
    {
        $updateRate->handle($request->user(), $request->taxRate());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Economy settings updated.')]);

        return to_route('economy.edit');
    }
}
