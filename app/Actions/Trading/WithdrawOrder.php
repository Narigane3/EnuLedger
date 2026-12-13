<?php

namespace App\Actions\Trading;

use App\Domain\Trading\Exceptions\OrderNotListed;
use App\Domain\Trading\TradingRepository;
use App\Models\MarketOrder;
use Illuminate\Support\Facades\DB;

class WithdrawOrder
{
    public function __construct(private readonly TradingRepository $trading) {}

    /**
     * Takes the order off the market: the units go back to the stock at the cost they left it with.
     * The tax already paid is not refunded and stays in the order.
     *
     * @throws OrderNotListed
     */
    public function handle(MarketOrder $order): MarketOrder
    {
        if ($order->status !== MarketOrder::LISTED) {
            throw OrderNotListed::create();
        }

        return DB::transaction(function () use ($order) {
            $units = $order->lots * $order->lot_size;

            $this->trading->addLot([
                'user_id' => $order->user_id,
                'server_id' => $order->server_id,
                'character_id' => $order->character_id,
                'item_key' => $order->item_key,
                'item_name' => $order->item_name,
                'catalog_item_id' => $order->catalog_item_id,
                'quantity_initial' => $units,
                'quantity_remaining' => $units,
                'unit_cost' => $order->unit_cost,
                'source' => 'other',
                'acquired_at' => now(),
            ]);

            return $this->trading->updateOrder($order, ['status' => MarketOrder::WITHDRAWN, 'resolved_at' => now()]);
        });
    }
}
