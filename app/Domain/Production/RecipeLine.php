<?php

namespace App\Domain\Production;

final readonly class RecipeLine
{
    public function __construct(
        public string $key,
        public string $name,
        public int $quantity,
    ) {}
}
