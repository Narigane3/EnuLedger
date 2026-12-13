<?php

namespace App\Domain\Trading;

/** A resolved traded item. */
final readonly class TradeItem
{
    public function __construct(
        public string $key,
        public string $name,
        public ?int $catalogItemId,
    ) {}
}
