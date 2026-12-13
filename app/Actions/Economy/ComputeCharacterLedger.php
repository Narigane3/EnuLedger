<?php

namespace App\Actions\Economy;

use App\Domain\Economy\LedgerSource;
use App\Domain\Economy\LedgerTotals;
use App\Models\Character;

class ComputeCharacterLedger
{
    public function __construct(private readonly LedgerSource $source) {}

    /**
     * @return array{total: LedgerTotals, sets: array<int, LedgerTotals>} sets keyed by set id
     */
    public function handle(Character $character): array
    {
        $items = $this->source->itemsForCharacter($character);

        return [
            'total' => LedgerTotals::fromItems($items),
            'sets' => $items->groupBy('equipment_set_id')
                ->map(fn ($group) => LedgerTotals::fromItems($group))
                ->all(),
        ];
    }
}
