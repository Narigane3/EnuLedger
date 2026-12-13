<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\DeleteReference;
use App\Actions\Admin\ListReferences;
use App\Actions\Admin\SaveReference;
use App\Domain\Admin\ReferenceType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReferenceRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ReferenceController extends Controller
{
    public function index(ListReferences $listReferences): Response
    {
        return Inertia::render('admin/referentials', $listReferences->handle());
    }

    public function store(ReferenceRequest $request, string $type, SaveReference $save): RedirectResponse
    {
        $save->create($request->type(), $request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Entry created.')]);

        return back();
    }

    public function update(ReferenceRequest $request, string $type, int $id, SaveReference $save): RedirectResponse
    {
        $save->update($request->type(), $id, $request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Entry updated.')]);

        return back();
    }

    public function destroy(string $type, int $id, DeleteReference $delete): RedirectResponse
    {
        $delete->handle(ReferenceType::from($type), $id);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Entry deleted.')]);

        return back();
    }
}
