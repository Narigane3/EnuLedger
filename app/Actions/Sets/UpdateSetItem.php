<?php

namespace App\Actions\Sets;

use App\Domain\Economy\HdvTax;
use App\Domain\Economy\SettingsRepository;
use App\Domain\Sets\Exceptions\InvalidStatusTransition;
use App\Domain\Sets\Exceptions\SalePriceRequired;
use App\Domain\Sets\ItemEventData;
use App\Domain\Sets\ItemEventType;
use App\Domain\Sets\ItemHistory;
use App\Domain\Sets\ItemStatus;
use App\Domain\Sets\ItemStatusMachine;
use App\Domain\Sets\SetItemChanges;
use App\Domain\Sets\SetItemRepository;
use App\Domain\Stats\Events\EquipmentSetChanged;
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
        private readonly SettingsRepository $settings,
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

        // Each listing (first one or a relisting at a new price) pays the HDV tax, kept even if the item never sells.
        $tax = null;
        if (($statusChanged && $to === ItemStatus::ForSale) || $relisted) {
            $rate = $this->settings->hdvTaxRate($item->equipmentSet->character->user_id);
            $tax = ['amount' => HdvTax::compute((int) $salePrice, $rate), 'rate' => $rate];
            $attributes['tax_rate'] = $rate;
            $attributes['tax_paid'] = $item->tax_paid + $tax['amount'];
        }

        if ($attributes === []) {
            return $item;
        }

        $result = DB::transaction(function () use ($item, $attributes, $from, $to, $statusChanged, $relisted, $tax, $actor) {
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
                    meta: $this->eventMeta($relisted, $before['sale_price'], $item, $tax, $type),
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

        event(new EquipmentSetChanged($item->equipment_set_id, 'item.updated'));

        return $result;
    }

    /**
     * @param  array{amount: int, rate: float}|null  $tax
     * @return array<string, mixed>|null
     */
    private function eventMeta(bool $relisted, ?int $previousSalePrice, SetItem $item, ?array $tax, ItemEventType $type): ?array
    {
        $meta = $relisted ? ['field' => 'sale_price', 'from' => $previousSalePrice, 'to' => $item->sale_price] : [];

        if ($tax !== null) {
            $meta += ['tax' => $tax['amount'], 'tax_rate' => $tax['rate']];
        }

        if ($type === ItemEventType::Sold) {
            $meta += ['net' => ($item->sale_price ?? 0) - $item->tax_paid];
        }

        return $meta === [] ? null : $meta;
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
