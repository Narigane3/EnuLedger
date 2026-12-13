<?php

namespace App\Domain\Trading;

/** @phpstan-type Shape array{min: int, avg: int, max: int, last: int, volatility: float, count: int} */
final readonly class PriceStats
{
    public function __construct(
        public int $min,
        public int $avg,
        public int $max,
        public int $last,
        /** Standard deviation / mean (0.12 = 12 %). */
        public float $volatility,
        public int $count,
    ) {}

    /** @return Shape */
    public function toArray(): array
    {
        return [
            'min' => $this->min,
            'avg' => $this->avg,
            'max' => $this->max,
            'last' => $this->last,
            'volatility' => $this->volatility,
            'count' => $this->count,
        ];
    }
}
