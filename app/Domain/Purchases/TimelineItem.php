<?php

namespace App\Domain\Purchases;

use App\Domain\Sets\ItemStatus;
use DateTimeImmutable;

/** An owned item with the money movements needed by the spending timeline. */
final readonly class TimelineItem
{
    public function __construct(
        public string $slotName,
        public string $characterName,
        public ItemStatus $status,
        public ?int $purchasePrice,
        public ?DateTimeImmutable $purchasedAt,
        public ?int $salePrice,
        public int $taxPaid,
        public ?DateTimeImmutable $soldAt,
    ) {}
}
