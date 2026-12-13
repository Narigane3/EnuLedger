<?php

namespace App\Domain\Stats;

final readonly class StatTotal
{
    public function __construct(
        public string $stat,
        /** characteristics | combat | damage | resistance */
        public string $group,
        public int $base = 0,
        public int $scroll = 0,
        public int $manual = 0,
        public int $items = 0,
        public int $panoplies = 0,
    ) {}

    public function total(): int
    {
        return $this->base + $this->scroll + $this->manual + $this->items + $this->panoplies;
    }

    /** @return array<string, int|string> */
    public function toArray(): array
    {
        return [
            'stat' => $this->stat,
            'group' => $this->group,
            'base' => $this->base,
            'scroll' => $this->scroll,
            'manual' => $this->manual,
            'items' => $this->items,
            'panoplies' => $this->panoplies,
            'total' => $this->total(),
        ];
    }
}
