<?php

namespace App\Domain\Import;

final readonly class ImportStuffData
{
    /** @param list<ImportLineData> $lines */
    public function __construct(
        public string $setName,
        public array $lines,
    ) {}
}
