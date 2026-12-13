<?php

namespace App\Domain\Stats\Events;

/**
 * Something that changes the statistics of a set happened (a line added, edited, moved, a setting changed...).
 * Dispatched after the change is committed; the listener stores a snapshot of the set totals.
 */
final readonly class EquipmentSetChanged
{
    public function __construct(
        public int $setId,
        public ?string $reason = null,
    ) {}
}
