<?php

namespace App\Domain\Sets;

use App\Models\EquipmentSet;
use App\Models\SetItem;
use Illuminate\Support\Collection;

/** Port: persistence of set items. */
interface SetItemRepository
{
    /** @return Collection<int, SetItem> */
    public function forSet(EquipmentSet $set): Collection;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(EquipmentSet $set, int $slotId, int $position, array $attributes = []): SetItem;

    public function countInSlot(EquipmentSet $set, int $slotId): int;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(SetItem $item, array $attributes): SetItem;

    public function delete(SetItem $item): void;

    public function hasCatalogItem(EquipmentSet $set, int $catalogItemId): bool;

    /**
     * An untouched placeholder line of the slot (no name, "to buy", no price, no notes), if any.
     */
    public function findEmptyLine(EquipmentSet $set, int $slotId): ?SetItem;
}
