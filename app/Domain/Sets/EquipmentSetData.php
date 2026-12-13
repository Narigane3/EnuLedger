<?php

namespace App\Domain\Sets;

final readonly class EquipmentSetData
{
    public function __construct(
        public string $name,
        public ?string $notes = null,
    ) {}
}
