<?php

namespace App\Actions\Economy;

use App\Domain\Economy\LedgerSource;
use App\Domain\Economy\LedgerTotals;
use App\Models\EquipmentSet;

class ComputeSetLedger
{
    public function __construct(private readonly LedgerSource $source) {}

    public function handle(EquipmentSet $set): LedgerTotals
    {
        return LedgerTotals::fromItems($this->source->itemsForSet($set));
    }
}
