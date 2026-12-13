<?php

namespace App\Http\Controllers\Import;

use App\Actions\Import\ExportSetCsv;
use App\Http\Controllers\Controller;
use App\Models\EquipmentSet;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class SetExportController extends Controller
{
    public function __invoke(EquipmentSet $equipmentSet, ExportSetCsv $exportSet): Response
    {
        Gate::authorize('view', $equipmentSet);

        $export = $exportSet->handle($equipmentSet);

        return response()->streamDownload(
            fn () => print $export['content'],
            $export['filename'],
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }
}
