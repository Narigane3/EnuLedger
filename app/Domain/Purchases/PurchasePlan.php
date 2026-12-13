<?php

namespace App\Domain\Purchases;

final readonly class PurchasePlan
{
    /** @param list<PurchaseLine> $lines */
    public function __construct(
        public array $lines,
        public PurchaseIndicators $indicators,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'lines' => array_map(fn (PurchaseLine $line) => $line->toArray(), $this->lines),
            'indicators' => $this->indicators->toArray(),
        ];
    }
}
