<?php

namespace App\Domain\Purchases;

final readonly class PurchaseLine
{
    public function __construct(
        public PlannedPurchase $purchase,
        public int $cumulativeCost,
        public bool $affordable,
        public bool $unpriced,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'setItemId' => $this->purchase->setItemId,
            'name' => $this->purchase->name,
            'setId' => $this->purchase->setId,
            'setName' => $this->purchase->setName,
            'characterId' => $this->purchase->characterId,
            'characterName' => $this->purchase->characterName,
            'slotName' => $this->purchase->slotName,
            'priority' => $this->purchase->priority,
            'estimatedPrice' => $this->purchase->estimatedPrice,
            'cumulativeCost' => $this->cumulativeCost,
            'affordable' => $this->affordable,
            'unpriced' => $this->unpriced,
        ];
    }
}
