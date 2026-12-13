<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Purchases\PlannedPurchase;
use App\Domain\Purchases\PurchaseSource;
use App\Domain\Purchases\SaleWatch;
use App\Domain\Purchases\TimelineItem;
use App\Domain\Sets\ItemStatus;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * One joined query per read, soft-deleted items, sets and characters excluded.
 */
class EloquentPurchaseSource implements PurchaseSource
{
    public function plannedPurchases(int $userId, ?int $characterId, ?int $setId): array
    {
        return $this->base($userId, $characterId, $setId)
            ->where('set_items.status', ItemStatus::ToBuy->value)
            ->whereNotNull('set_items.name')
            ->where('set_items.name', '!=', '')
            ->get([
                'set_items.id as item_id', 'set_items.name', 'set_items.priority', 'set_items.estimated_price',
                'equipment_sets.id as set_id', 'equipment_sets.name as set_name',
                'characters.id as character_id', 'characters.name as character_name',
                'slots.name as slot_name',
            ])
            ->map(fn ($row) => new PlannedPurchase(
                (int) $row->item_id,
                (string) $row->name,
                (int) $row->set_id,
                (string) $row->set_name,
                (int) $row->character_id,
                (string) $row->character_name,
                (string) $row->slot_name,
                $row->priority === null ? null : (int) $row->priority,
                $row->estimated_price === null ? null : (int) $row->estimated_price,
            ))
            ->pipe(fn ($rows) => array_values($rows->all()));
    }

    public function itemsForSale(int $userId, ?int $characterId, ?int $setId): array
    {
        return $this->base($userId, $characterId, $setId)
            ->where('set_items.status', ItemStatus::ForSale->value)
            ->whereNotNull('set_items.sale_price')
            ->orderBy('set_items.listed_at')
            ->get([
                'set_items.id as item_id', 'set_items.name', 'set_items.sale_price', 'set_items.tax_paid', 'set_items.listed_at',
                'equipment_sets.id as set_id', 'equipment_sets.name as set_name', 'characters.name as character_name',
            ])
            ->map(fn ($row) => new SaleWatch(
                (int) $row->item_id,
                (string) ($row->name ?? ''),
                (int) $row->set_id,
                (string) $row->set_name,
                (string) $row->character_name,
                (int) $row->sale_price,
                (int) $row->tax_paid,
                $this->date($row->listed_at),
            ))
            ->pipe(fn ($rows) => array_values($rows->all()));
    }

    public function timelineItems(int $userId, ?int $characterId): array
    {
        return $this->base($userId, $characterId, null)
            ->whereIn('set_items.status', [
                ItemStatus::Bought->value, ItemStatus::Equipped->value, ItemStatus::ForSale->value, ItemStatus::Sold->value,
            ])
            ->get([
                'set_items.status', 'set_items.purchase_price', 'set_items.purchased_at', 'set_items.sale_price',
                'set_items.tax_paid', 'set_items.sold_at',
                'slots.name as slot_name', 'characters.name as character_name',
            ])
            ->map(fn ($row) => new TimelineItem(
                (string) $row->slot_name,
                (string) $row->character_name,
                ItemStatus::from($row->status),
                $row->purchase_price === null ? null : (int) $row->purchase_price,
                $this->date($row->purchased_at),
                $row->sale_price === null ? null : (int) $row->sale_price,
                (int) $row->tax_paid,
                $this->date($row->sold_at),
            ))
            ->pipe(fn ($rows) => array_values($rows->all()));
    }

    public function sets(int $userId): array
    {
        return DB::table('equipment_sets')
            ->join('characters', 'characters.id', '=', 'equipment_sets.character_id')
            ->whereNull('equipment_sets.deleted_at')
            ->whereNull('characters.deleted_at')
            ->where('characters.user_id', $userId)
            ->orderBy('characters.name')
            ->orderBy('equipment_sets.name')
            ->get(['equipment_sets.id', 'equipment_sets.name', 'equipment_sets.character_id'])
            ->map(fn ($row) => ['id' => (int) $row->id, 'name' => (string) $row->name, 'characterId' => (int) $row->character_id])
            ->pipe(fn ($rows) => array_values($rows->all()));
    }

    public function characters(int $userId): array
    {
        return DB::table('characters')
            ->whereNull('deleted_at')
            ->where('user_id', $userId)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($row) => ['id' => (int) $row->id, 'name' => (string) $row->name])
            ->pipe(fn ($rows) => array_values($rows->all()));
    }

    private function base(int $userId, ?int $characterId, ?int $setId): Builder
    {
        return DB::table('set_items')
            ->join('equipment_sets', 'equipment_sets.id', '=', 'set_items.equipment_set_id')
            ->join('characters', 'characters.id', '=', 'equipment_sets.character_id')
            ->join('slots', 'slots.id', '=', 'set_items.slot_id')
            ->whereNull('set_items.deleted_at')
            ->whereNull('equipment_sets.deleted_at')
            ->whereNull('characters.deleted_at')
            ->where('characters.user_id', $userId)
            ->when($characterId !== null, fn (Builder $query) => $query->where('characters.id', $characterId))
            ->when($setId !== null, fn (Builder $query) => $query->where('equipment_sets.id', $setId));
    }

    private function date(mixed $value): ?DateTimeImmutable
    {
        return $value === null ? null : CarbonImmutable::parse($value)->toDateTimeImmutable();
    }
}
