<?php

namespace App\Actions\Trading;

use App\Domain\Trading\Exceptions\CharacterServerMismatch;
use App\Domain\Trading\PurchaseData;
use App\Domain\Trading\TradingRepository;
use App\Models\StockLot;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RecordPurchase
{
    public function __construct(
        private readonly TradingRepository $trading,
        private readonly ResolveTradeItem $resolveItem,
        private readonly RecordPriceObservation $observations,
    ) {}

    /**
     * Adds units to the stock at their unit cost and leaves a price observation (source "purchase").
     * Harvested or crafted units can be added with a cost of 0 (or their market value).
     *
     * @throws CharacterServerMismatch
     */
    public function handle(User $user, PurchaseData $data): StockLot
    {
        $item = $this->resolveItem->handle($data->catalogItemId, $data->itemName);

        if ($data->characterId !== null) {
            $character = $this->trading->findCharacter($user->id, $data->characterId);

            if ($character === null || $character->server_id !== $data->serverId) {
                throw CharacterServerMismatch::create();
            }
        }

        return DB::transaction(function () use ($user, $data, $item) {
            $units = $data->lots * $data->lotSize;

            $lot = $this->trading->addLot([
                'user_id' => $user->id,
                'server_id' => $data->serverId,
                'character_id' => $data->characterId,
                'item_key' => $item->key,
                'item_name' => $item->name,
                'catalog_item_id' => $item->catalogItemId,
                'quantity_initial' => $units,
                'quantity_remaining' => $units,
                'unit_cost' => (int) round($data->lotPrice / $data->lotSize),
                'source' => $data->source,
                'acquired_at' => now(),
            ]);

            $this->observations->record($user->id, $data->serverId, $item, $data->lotSize, $data->lotPrice, 'purchase');

            return $lot;
        });
    }
}
