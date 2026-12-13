<?php

namespace App\Domain\Purchases;

/** An item still to buy (status "to buy", with a name): one candidate purchase. */
final readonly class PlannedPurchase
{
    public function __construct(
        public int $setItemId,
        public string $name,
        public int $setId,
        public string $setName,
        public int $characterId,
        public string $characterName,
        public string $slotName,
        public ?int $priority,
        public ?int $estimatedPrice,
    ) {}
}
