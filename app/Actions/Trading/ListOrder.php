<?php

namespace App\Actions\Trading;

use App\Domain\Economy\HdvTax;
use App\Domain\Economy\SettingsRepository;
use App\Domain\Trading\Exceptions\CharacterServerMismatch;
use App\Domain\Trading\Exceptions\InsufficientStock;
use App\Domain\Trading\Exceptions\UnknownTradeItem;
use App\Domain\Trading\ListOrderData;
use App\Domain\Trading\StockBook;
use App\Domain\Trading\StockEntry;
use App\Domain\Trading\TradeItem;
use App\Domain\Trading\TradingRepository;
use App\Models\MarketOrder;
use App\Models\StockLot;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ListOrder
{
    public function __construct(
        private readonly TradingRepository $trading,
        private readonly SettingsRepository $settings,
        private readonly RecordPriceObservation $observations,
    ) {}

    /**
     * Puts units of the stock on sale. The units leave the stock at its weighted average cost and the HDV
     * tax is paid now, whether the order sells or not (same rule as stuff items, CDC §5.5).
     *
     * @throws InsufficientStock
     * @throws UnknownTradeItem
     * @throws CharacterServerMismatch
     */
    public function handle(User $user, ListOrderData $data): MarketOrder
    {
        if ($data->characterId !== null) {
            $character = $this->trading->findCharacter($user->id, $data->characterId);

            if ($character === null || $character->server_id !== $data->serverId) {
                throw CharacterServerMismatch::create();
            }
        }

        return DB::transaction(function () use ($user, $data) {
            $lots = $this->trading->lotsForItem($user->id, $data->serverId, $data->itemKey);

            if ($lots->isEmpty()) {
                throw InsufficientStock::for($data->lots * $data->lotSize, 0);
            }

            $book = new StockBook($lots->map(fn (StockLot $lot) => new StockEntry($lot->id, $lot->quantity_remaining, $lot->unit_cost))->all());
            $take = $book->take($data->lots * $data->lotSize);

            foreach ($lots as $lot) {
                $taken = $take->consumptions[$lot->id] ?? 0;
                if ($taken > 0) {
                    $this->trading->setLotRemaining($lot, $lot->quantity_remaining - $taken);
                }
            }

            $first = $lots->first();
            $rate = $this->settings->hdvTaxRate($user->id);
            $tax = HdvTax::compute($data->lots * $data->lotPrice, $rate);

            $order = $this->trading->createOrder([
                'user_id' => $user->id,
                'server_id' => $data->serverId,
                'character_id' => $data->characterId,
                'item_key' => $data->itemKey,
                'item_name' => $first->item_name,
                'catalog_item_id' => $first->catalog_item_id,
                'lots' => $data->lots,
                'lot_size' => $data->lotSize,
                'lot_price' => $data->lotPrice,
                'unit_cost' => $take->unitCost,
                'tax_rate' => $rate,
                'tax_paid' => $tax,
                'status' => MarketOrder::LISTED,
                'listed_at' => now(),
            ]);

            $this->observations->record(
                $user->id,
                $data->serverId,
                new TradeItem($data->itemKey, $first->item_name, $first->catalog_item_id),
                $data->lotSize,
                $data->lotPrice,
                'listing',
            );

            return $order;
        });
    }
}
