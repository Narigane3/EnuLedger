<?php

namespace App\Domain\Production;

/** Price quotes by item key ("c:123", "n:consumable-141") for one user on one server. */
final readonly class PriceBook
{
    /** @param array<string, PriceQuote> $quotes */
    public function __construct(private array $quotes = []) {}

    public function quote(string $key): PriceQuote
    {
        return $this->quotes[$key] ?? new PriceQuote;
    }
}
