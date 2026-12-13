<?php

namespace App\Http\Requests\Concerns;

use App\Domain\Shared\Kamas;

/** Accepts "90k", "1,2m", "1 295 000 K" for the given price fields (see App\Domain\Shared\Kamas). */
trait ParsesKamas
{
    /** @param list<string> $fields */
    protected function parseKamasFields(array $fields): void
    {
        $parsed = [];

        foreach ($fields as $field) {
            if ($this->exists($field)) {
                $raw = $this->input($field);
                $parsed[$field] = is_string($raw) && trim($raw) === '' ? null : (Kamas::parse($raw) ?? $raw);
            }
        }

        $this->merge($parsed);
    }
}
