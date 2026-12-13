<?php

namespace App\Http\Controllers\Import;

use App\Actions\Import\ExportCharacterCsv;
use App\Http\Controllers\Controller;
use App\Models\Character;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class CharacterExportController extends Controller
{
    public function __invoke(Character $character, ExportCharacterCsv $exportCharacter): Response
    {
        Gate::authorize('view', $character);

        $export = $exportCharacter->handle($character);

        return response()->streamDownload(
            fn () => print $export['content'],
            $export['filename'],
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }
}
