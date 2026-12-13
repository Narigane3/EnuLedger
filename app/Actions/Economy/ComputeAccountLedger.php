<?php

namespace App\Actions\Economy;

use App\Domain\Economy\LedgerSource;
use App\Domain\Economy\LedgerTotals;
use App\Models\SetItem;
use App\Models\User;

class ComputeAccountLedger
{
    public function __construct(private readonly LedgerSource $source) {}

    /**
     * @return array{total: LedgerTotals, characters: array<int, LedgerTotals>} characters keyed by character id
     */
    public function handle(User $user): array
    {
        $items = $this->source->itemsForUser($user->id);

        return [
            'total' => LedgerTotals::fromItems($items),
            'characters' => $items->groupBy(fn (SetItem $item) => $item->equipmentSet->character_id)
                ->map(fn ($group) => LedgerTotals::fromItems($group))
                ->all(),
        ];
    }
}
