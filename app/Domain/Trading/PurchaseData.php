<?php

namespace App\Domain\Trading;

/** Input of RecordPurchase: items bought on the HDV, harvested, crafted... and added to the stock. */
final readonly class PurchaseData
{
    public function __construct(
        public int $serverId,
        public ?int $catalogItemId,
        public ?string $itemName,
        public int $lots,
        public int $lotSize,
        public int $lotPrice,
        public ?int $characterId = null,
        public string $source = 'hdv',
    ) {}
}
