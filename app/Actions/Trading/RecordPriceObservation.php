<?php

namespace App\Actions\Trading;

use App\Domain\Trading\ObservationData;
use App\Domain\Trading\TradeItem;
use App\Domain\Trading\TradingRepository;
use App\Models\PriceObservation;
use App\Models\User;

class RecordPriceObservation
{
    public function __construct(
        private readonly TradingRepository $trading,
        private readonly ResolveTradeItem $resolveItem,
    ) {}

    public function handle(User $user, ObservationData $data): PriceObservation
    {
        $item = $this->resolveItem->handle($data->catalogItemId, $data->itemName);

        return $this->record($user->id, $data->serverId, $item, $data->lotSize, $data->lotPrice, 'manual');
    }

    /** Shared by purchases and listings, which also leave a price observation behind. */
    public function record(int $userId, int $serverId, TradeItem $item, int $lotSize, int $lotPrice, string $source): PriceObservation
    {
        return $this->trading->addObservation([
            'user_id' => $userId,
            'server_id' => $serverId,
            'item_key' => $item->key,
            'item_name' => $item->name,
            'catalog_item_id' => $item->catalogItemId,
            'lot_size' => $lotSize,
            'lot_price' => $lotPrice,
            'unit_price' => (int) round($lotPrice / $lotSize),
            'source' => $source,
            'observed_at' => now(),
        ]);
    }
}
