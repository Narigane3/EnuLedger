<?php

namespace App\Domain\Purchases;

use App\Domain\Sets\ItemStatus;
use DateTimeImmutable;

/**
 * Pure aggregation of the money flows over the last 12 months (CDC F9.7).
 *
 * - spent: purchase prices of items bought that month (purchased_at)
 * - resold: net resale (sale price - taxes) of items sold that month (sold_at)
 * - net = spent - resold; cumulativeNet starts from what happened before the 12-month window
 * - bySlot / byCharacter: purchase prices of every owned item, largest first
 */
final class SpendingTimeline
{
    public const MONTHS = 12;

    /**
     * @param  list<TimelineItem>  $items
     * @return array{months: list<array{month: string, spent: int, resold: int, net: int, cumulativeNet: int}>, bySlot: list<array{name: string, amount: int}>, byCharacter: list<array{name: string, amount: int}>}
     */
    public function build(array $items, DateTimeImmutable $now): array
    {
        $first = $now->modify('first day of this month')->modify('-'.(self::MONTHS - 1).' months');
        $window = $first->format('Y-m');

        $months = [];
        for ($i = 0; $i < self::MONTHS; $i++) {
            $months[$first->modify("+$i months")->format('Y-m')] = ['spent' => 0, 'resold' => 0];
        }

        $before = 0;
        $bySlot = [];
        $byCharacter = [];

        foreach ($items as $item) {
            if ($item->status->isOwned() && $item->purchasePrice !== null) {
                $bySlot[$item->slotName] = ($bySlot[$item->slotName] ?? 0) + $item->purchasePrice;
                $byCharacter[$item->characterName] = ($byCharacter[$item->characterName] ?? 0) + $item->purchasePrice;
            }

            if ($item->purchasedAt !== null && $item->purchasePrice !== null) {
                $this->add($months, $window, $before, $item->purchasedAt->format('Y-m'), 'spent', $item->purchasePrice, $item->purchasePrice);
            }

            if ($item->status === ItemStatus::Sold && $item->soldAt !== null && $item->salePrice !== null) {
                $net = $item->salePrice - $item->taxPaid;
                $this->add($months, $window, $before, $item->soldAt->format('Y-m'), 'resold', $net, -$net);
            }
        }

        $cumulative = $before;
        $rows = [];
        foreach ($months as $month => $flow) {
            $net = $flow['spent'] - $flow['resold'];
            $cumulative += $net;
            $rows[] = ['month' => $month, 'spent' => $flow['spent'], 'resold' => $flow['resold'], 'net' => $net, 'cumulativeNet' => $cumulative];
        }

        return ['months' => $rows, 'bySlot' => $this->ranked($bySlot), 'byCharacter' => $this->ranked($byCharacter)];
    }

    /**
     * @param  array<string, array<string, int>>  $months
     */
    private function add(array &$months, string $window, int &$before, string $month, string $field, int $amount, int $netEffect): void
    {
        if ($month < $window) {
            $before += $netEffect;
        } elseif (isset($months[$month])) {
            $months[$month][$field] += $amount;
        }
    }

    /**
     * @param  array<string, int>  $amounts
     * @return list<array{name: string, amount: int}>
     */
    private function ranked(array $amounts): array
    {
        $rows = [];
        foreach ($amounts as $name => $amount) {
            $rows[] = ['name' => (string) $name, 'amount' => $amount];
        }

        usort($rows, fn (array $a, array $b) => [$b['amount'], $a['name']] <=> [$a['amount'], $b['name']]);

        return $rows;
    }
}
