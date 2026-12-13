<?php

namespace App\Actions\Sets;

use App\Domain\Sets\Exceptions\InvalidStatusTransition;
use App\Domain\Sets\Exceptions\SalePriceRequired;
use App\Domain\Sets\ItemEventData;
use App\Domain\Sets\ItemEventType;
use App\Domain\Sets\ItemHistory;
use App\Domain\Sets\ItemStatus;
use App\Domain\Sets\ItemStatusMachine;
use App\Domain\Sets\SetItemChanges;
use App\Domain\Sets\SetItemRepository;
use App\Models\SetItem;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class UpdateSetItem
{
    private const PRICE_FIELDS = ['estimated_price', 'purchase_price', 'sale_price'];

    public function __construct(
        private readonly SetItemRepository $items,
        private readonly ItemHistory $history,
    ) {}

    /**
     * Applies a partial update, enforces the status rules and writes the history.
     *
     * @throws InvalidStatusTransition
     * @throws SalePriceRequired
     */
    public function handle(SetItem $item, SetItemChanges $changes, ?User $actor = null): SetItem
    {
        $from = $item->status;
        $to = $changes->get('status') ?? $from;
        ItemStatusMachine::assertCanTransition($from, $to);

        $attributes = Arr::only($changes->values, ['name', 'estimated_price', 'priority', 'purchase_price', 'sale_price', 'notes']);
        $attributes = array_filter(
            $attributes,
            fn ($value, string $key) => $item->getAttribute($key) !== $value,
            ARRAY_FILTER_USE_BOTH,
        );

        $salePrice = array_key_exists('sale_price', $attributes) ? $attributes['sale_price'] : $item->sale_price;
        if ($to === ItemStatus::ForSale && $salePrice === null) {
            throw SalePriceRequired::create();
        }

        $statusChanged = $to !== $from;
        $relisted = ! $statusChanged && $to === ItemStatus::ForSale && array_key_exists('sale_price', $attributes);

        if ($statusChanged) {
            $attributes['status'] = $to;
            $attributes += $this->dateChanges($item, $from, $to);
        } elseif ($relisted) {
            $attributes['listed_at'] = now();
        }

        if ($attributes === []) {
            return $item;
        }

        return DB::transaction(function () use ($item, $attributes, $from, $to, $statusChanged, $relisted, $actor) {
            $before = $item->only(self::PRICE_FIELDS);
            $item = $this->items->update($item, $attributes);

            $salePriceCovered = false;

            if ($statusChanged || $relisted) {
                $type = match (true) {
                    $relisted => ItemEventType::Relisted,
                    $to === ItemStatus::ForSale => ItemEventType::Listed,
                    $to === ItemStatus::Sold => ItemEventType::Sold,
                    $from === ItemStatus::ForSale => ItemEventType::Withdrawn,
                    default => ItemEventType::StatusChanged,
                };
                $salePriceCovered = in_array($type, [ItemEventType::Listed, ItemEventType::Relisted, ItemEventType::Sold], true);

                $this->history->record(new ItemEventData(
                    $item->id, $actor?->id, $type, $from, $to,
                    amount: $salePriceCovered ? $item->sale_price : null,
                    meta: $relisted ? ['field' => 'sale_price', 'from' => $before['sale_price'], 'to' => $item->sale_price] : null,
                ));
            }

            foreach (self::PRICE_FIELDS as $field) {
                if (! array_key_exists($field, $attributes) || ($field === 'sale_price' && $salePriceCovered)) {
                    continue;
                }

                $this->history->record(new ItemEventData(
                    $item->id, $actor?->id, ItemEventType::PriceChanged, $from, $item->status,
                    amount: $item->{$field},
                    meta: ['field' => $field, 'from' => $before[$field], 'to' => $item->{$field}],
                ));
            }

            return $item;
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function dateChanges(SetItem $item, ItemStatus $from, ItemStatus $to): array
    {
        $dates = [];

        if ($to->isOwned() && $item->purchased_at === null) {
            $dates['purchased_at'] = now();
        }

        if ($to === ItemStatus::ForSale) {
            $dates['listed_at'] = now();
            $dates['sold_at'] = null;
        } elseif ($to === ItemStatus::Sold) {
            $dates['sold_at'] = now();
        } else {
            $dates['listed_at'] = null;
            $dates['sold_at'] = null;
        }

        return $dates;
    }
}
