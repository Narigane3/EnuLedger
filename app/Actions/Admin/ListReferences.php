<?php

namespace App\Actions\Admin;

use App\Domain\Admin\ReferenceAdmin;
use App\Domain\Admin\ReferenceType;

class ListReferences
{
    public function __construct(private readonly ReferenceAdmin $references) {}

    /** @return array{classes: array<int, array<string, mixed>>, servers: array<int, array<string, mixed>>, slots: array<int, array<string, mixed>>} */
    public function handle(): array
    {
        return [
            'classes' => $this->references->list(ReferenceType::Classes),
            'servers' => $this->references->list(ReferenceType::Servers),
            'slots' => $this->references->list(ReferenceType::Slots),
        ];
    }
}
