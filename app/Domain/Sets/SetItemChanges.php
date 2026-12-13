<?php

namespace App\Domain\Sets;

/**
 * Partial update of a set item (inline editing sends only the edited field).
 * Keys: name, status (ItemStatus), estimated_price, priority, purchase_price, sale_price, notes.
 */
final readonly class SetItemChanges
{
    /**
     * @param  array<string, mixed>  $values  only the fields that were sent
     */
    public function __construct(public array $values) {}

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->values);
    }

    public function get(string $key): mixed
    {
        return $this->values[$key] ?? null;
    }
}
