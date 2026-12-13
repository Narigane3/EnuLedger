<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Economy\GetEconomySettings;
use App\Actions\Economy\UpdateEconomySettings;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\EconomySettingsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EconomyController extends Controller
{
    public function edit(Request $request, GetEconomySettings $getSettings): Response
    {
        $settings = $getSettings->handle($request->user());

        return Inertia::render('settings/economy', [
            'hdvTaxRate' => $settings->taxRate,
            'profitability' => [
                'greenPercent' => $settings->thresholds->green,
                'amberPercent' => $settings->thresholds->amber,
                'staleDays' => $settings->staleDays,
            ],
        ]);
    }

    public function update(EconomySettingsRequest $request, UpdateEconomySettings $updateSettings): RedirectResponse
    {
        $updateSettings->handle(
            $request->user(),
            $request->taxRate(),
            $request->greenPercent(),
            $request->amberPercent(),
            $request->staleDays(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Economy settings updated.')]);

        return to_route('economy.edit');
    }
}
