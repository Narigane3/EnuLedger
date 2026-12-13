<?php

namespace App\Domain\Sets;

final readonly class ItemEventData
{
    /**
     * @param  array<string, mixed>|null  $meta
     */
    public function __construct(
        public int $setItemId,
        public ?int $userId,
        public ItemEventType $type,
        public ?ItemStatus $from = null,
        public ?ItemStatus $to = null,
        public ?int $amount = null,
        public ?array $meta = null,
        public ?string $note = null,
    ) {}
}
