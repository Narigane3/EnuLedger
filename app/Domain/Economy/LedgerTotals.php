<?php

namespace App\Domain\Economy;

use App\Domain\Sets\ItemStatus;
use App\Models\SetItem;

/**
 * Money totals of a group of items (a set, a character, an account), CDC §5.5.
 * Always computed from the rows, never stored. All amounts are integer kamas.
 *
 * - invested: purchase prices of every owned item (bought, equipped, for sale, sold)
 * - realizedResale: what sold items really brought back = sale price - taxes paid (realized figure)
 * - theoreticalValue: listing prices of items currently for sale (not realized yet)
 * - taxesPaid: every HDV tax paid, including on items that did not sell
 * - netCost: invested - realizedResale + taxes paid on items not sold (money really lost so far)
 * - projectedNetCost: netCost if every item for sale sold at its listing price
 */
final readonly class LedgerTotals
{
    public function __construct(
        public int $invested = 0,
        public int $realizedResale = 0,
        public int $theoreticalValue = 0,
        public int $taxesPaid = 0,
        public int $taxesOnUnsold = 0,
        public int $soldCount = 0,
        public int $forSaleCount = 0,
    ) {}

    /** @param iterable<SetItem> $items */
    public static function fromItems(iterable $items): self
    {
        $invested = $realized = $theoretical = $taxes = $taxesUnsold = $sold = $forSale = 0;

        foreach ($items as $item) {
            $taxes += $item->tax_paid;

            if ($item->status === ItemStatus::Sold) {
                $sold++;
                $realized += ($item->sale_price ?? 0) - $item->tax_paid;
            } else {
                $taxesUnsold += $item->tax_paid;
            }

            if ($item->status->isOwned()) {
                $invested += $item->purchase_price ?? 0;
            }

            if ($item->status === ItemStatus::ForSale) {
                $forSale++;
                $theoretical += $item->sale_price ?? 0;
            }
        }

        return new self($invested, $realized, $theoretical, $taxes, $taxesUnsold, $sold, $forSale);
    }

    public function netCost(): int
    {
        return $this->invested - $this->realizedResale + $this->taxesOnUnsold;
    }

    public function projectedNetCost(): int
    {
        return $this->netCost() - $this->theoreticalValue;
    }

    public function plus(self $other): self
    {
        return new self(
            $this->invested + $other->invested,
            $this->realizedResale + $other->realizedResale,
            $this->theoreticalValue + $other->theoreticalValue,
            $this->taxesPaid + $other->taxesPaid,
            $this->taxesOnUnsold + $other->taxesOnUnsold,
            $this->soldCount + $other->soldCount,
            $this->forSaleCount + $other->forSaleCount,
        );
    }

    /** @return array<string, int> */
    public function toArray(): array
    {
        return [
            'invested' => $this->invested,
            'realizedResale' => $this->realizedResale,
            'theoreticalValue' => $this->theoreticalValue,
            'taxesPaid' => $this->taxesPaid,
            'netCost' => $this->netCost(),
            'projectedNetCost' => $this->projectedNetCost(),
            'soldCount' => $this->soldCount,
            'forSaleCount' => $this->forSaleCount,
        ];
    }
}
