<?php

namespace App\Domain\Admin;

/** Input of the reference data use cases. Slot-only fields are ignored for classes and servers. */
final readonly class ReferenceData
{
    public function __construct(
        public string $name,
        public ?string $slug = null,
        public ?string $group = null,
        public ?int $maxPerSet = null,
        public ?int $sortOrder = null,
    ) {}
}
