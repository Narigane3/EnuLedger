<?php

namespace App\Domain\Characters;

/**
 * Input of the character use cases, independent from HTTP and Eloquent.
 */
final readonly class CharacterData
{
    public function __construct(
        public string $name,
        public int $breedClassId,
        public int $serverId,
        public ?string $notes = null,
    ) {}
}
