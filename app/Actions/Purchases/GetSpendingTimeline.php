<?php

namespace App\Actions\Purchases;

use App\Domain\Purchases\PurchaseSource;
use App\Domain\Purchases\SpendingTimeline;
use App\Models\User;
use DateTimeImmutable;

class GetSpendingTimeline
{
    public function __construct(
        private readonly PurchaseSource $source,
        private readonly SpendingTimeline $timeline = new SpendingTimeline,
    ) {}

    /**
     * @return array{months: list<array{month: string, spent: int, resold: int, net: int, cumulativeNet: int}>, bySlot: list<array{name: string, amount: int}>, byCharacter: list<array{name: string, amount: int}>}
     */
    public function handle(User $user, ?int $characterId = null, ?DateTimeImmutable $now = null): array
    {
        return $this->timeline->build(
            $this->source->timelineItems($user->id, $characterId),
            $now ?? now()->toDateTimeImmutable(),
        );
    }
}
