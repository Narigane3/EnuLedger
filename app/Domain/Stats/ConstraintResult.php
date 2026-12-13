<?php

namespace App\Domain\Stats;

final readonly class ConstraintResult
{
    public function __construct(
        public ConstraintKind $kind,
        public ConstraintStatus $status,
        /** Human text, French, e.g. "Force > 99", "Niveau 150". */
        public string $label,
        public ?int $required = null,
        public ?int $actual = null,
        /** How much is missing to satisfy the condition (null when satisfied or not numeric). */
        public ?int $missing = null,
        public ?string $stat = null,
        public ?string $raw = null,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'kind' => $this->kind->value,
            'status' => $this->status->value,
            'label' => $this->label,
            'required' => $this->required,
            'actual' => $this->actual,
            'missing' => $this->missing,
            'stat' => $this->stat,
            'raw' => $this->raw,
        ];
    }
}
