<?php

namespace App\Domain\Stats;

final readonly class ItemConstraints
{
    /** @param list<ConstraintResult> $results */
    public function __construct(
        public int $setItemId,
        public string $name,
        public array $results,
    ) {}

    public function failing(): int
    {
        return count(array_filter($this->results, fn (ConstraintResult $r) => $r->status === ConstraintStatus::Fail));
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'itemId' => $this->setItemId,
            'name' => $this->name,
            'results' => array_map(fn (ConstraintResult $r) => $r->toArray(), $this->results),
        ];
    }
}
