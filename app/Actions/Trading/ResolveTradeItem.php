<?php

namespace App\Actions\Trading;

use App\Domain\Catalog\CatalogQuery;
use App\Domain\Trading\Exceptions\UnknownTradeItem;
use App\Domain\Trading\ItemKey;
use App\Domain\Trading\TradeItem;

/** Turns "a catalogue id or a free-text name" into a stable trade item (key + display name). */
class ResolveTradeItem
{
    public function __construct(private readonly CatalogQuery $catalog) {}

    /** @throws UnknownTradeItem */
    public function handle(?int $catalogItemId, ?string $name): TradeItem
    {
        if ($catalogItemId !== null) {
            $item = $this->catalog->findTradable($catalogItemId) ?? throw UnknownTradeItem::create();

            return new TradeItem(ItemKey::for($item->id, $item->name), $item->name, $item->id);
        }

        $name = trim((string) $name);
        if ($name === '' || ItemKey::for(null, $name) === 'n:') {
            throw UnknownTradeItem::create();
        }

        return new TradeItem(ItemKey::for(null, $name), $name, null);
    }
}
