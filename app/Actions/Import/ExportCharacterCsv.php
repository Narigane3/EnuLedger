<?php

namespace App\Actions\Import;

use App\Domain\Import\SetCsvExporter;
use App\Domain\Sets\EquipmentSetRepository;
use App\Models\Character;
use Illuminate\Support\Str;

class ExportCharacterCsv
{
    public function __construct(
        private readonly EquipmentSetRepository $sets,
        private readonly ExportSetCsv $exportSet,
        private readonly SetCsvExporter $exporter,
    ) {}

    /** @return array{filename: string, content: string} every set of the character, one sheet each */
    public function handle(Character $character): array
    {
        $sheets = $this->sets->forCharacter($character->id)
            ->map(fn ($set) => $this->exportSet->sheet($set))
            ->values()
            ->all();

        return [
            'filename' => Str::slug($character->name).'-'.now()->format('Y-m-d').'.csv',
            'content' => $this->exporter->export($sheets),
        ];
    }
}
