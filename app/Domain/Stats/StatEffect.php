<?php

namespace App\Domain\Stats;

/** One effect line of a catalogue item (or one line of a panoplie bonus). */
final readonly class StatEffect
{
    public function __construct(
        public string $stat,
        public int $min,
        public int $max,
        /** Effective value: the max for a range, the single value otherwise (catalog_item_effects.value). */
        public int $value,
        /** True for weapon/active effects (damage dealt by a weapon, AP removed...): never added to the totals. */
        public bool $isActive = false,
    ) {}
}
