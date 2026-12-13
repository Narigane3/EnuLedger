<?php

namespace App\Domain\Trading;

final readonly class ObservationData
{
    public function __construct(
        public int $serverId,
        public ?int $catalogItemId,
        public ?string $itemName,
        public int $lotSize,
        public int $lotPrice,
    ) {}
}
