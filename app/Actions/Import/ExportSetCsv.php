<?php

namespace App\Actions\Import;

use App\Domain\Import\ExportLine;
use App\Domain\Import\SetCsvExporter;
use App\Domain\Sets\ItemStatus;
use App\Domain\Sets\SetItemRepository;
use App\Models\EquipmentSet;
use App\Models\SetItem;
use Illuminate\Support\Str;

class ExportSetCsv
{
    public function __construct(
        private readonly SetItemRepository $items,
        private readonly SetCsvExporter $exporter,
    ) {}

    /**
     * Purchase prices are exported for owned lines, resale prices for sold lines only (a price on an item that is
     * only for sale is theoretical and would read as a sale when re-imported).
     *
     * @return array{filename: string, content: string}
     */
    public function handle(EquipmentSet $set): array
    {
        return [
            'filename' => Str::slug($set->name).'-'.now()->format('Y-m-d').'.csv',
            'content' => $this->exporter->export([$this->sheet($set)]),
        ];
    }

    /** @return array{title: string, lines: array<int, ExportLine>} */
    public function sheet(EquipmentSet $set): array
    {
        $lines = $this->items->forSet($set)->map(fn (SetItem $item) => new ExportLine(
            $item->slot->slug,
            $item->position,
            $item->name,
            $item->status->isOwned() ? $item->purchase_price : null,
            $item->status === ItemStatus::Sold ? $item->sale_price : null,
        ))->values()->all();

        return ['title' => $set->name, 'lines' => $lines];
    }
}
