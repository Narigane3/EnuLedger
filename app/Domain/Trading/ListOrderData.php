<?php

namespace App\Domain\Trading;

final readonly class ListOrderData
{
    public function __construct(
        public int $serverId,
        public string $itemKey,
        public int $lots,
        public int $lotSize,
        public int $lotPrice,
        public ?int $characterId = null,
    ) {}
}
