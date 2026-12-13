<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\GetCatalogOverview;
use App\Actions\Admin\StartCatalogSync;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SyncCatalogRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CatalogAdminController extends Controller
{
    public function index(GetCatalogOverview $overview): Response
    {
        return Inertia::render('admin/catalog', $overview->handle());
    }

    public function sync(SyncCatalogRequest $request, StartCatalogSync $startSync): RedirectResponse
    {
        $startSync->handle($request->force());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Synchronisation started in the background.')]);

        return back();
    }
}
