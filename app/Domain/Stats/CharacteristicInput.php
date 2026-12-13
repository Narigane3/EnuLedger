<?php

namespace App\Domain\Stats;

/** Points typed by the user for a set: invested base points, scrolls, manual bonuses (exo, temporary...). */
final readonly class CharacteristicInput
{
    public function __construct(
        public string $stat,
        public CharacteristicSource $source,
        public int $value,
    ) {}
}
