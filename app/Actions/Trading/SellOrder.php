<?php

namespace App\Actions\Trading;

use App\Domain\Trading\Exceptions\OrderNotListed;
use App\Domain\Trading\TradingRepository;
use App\Models\MarketOrder;

class SellOrder
{
    public function __construct(private readonly TradingRepository $trading) {}

    /** @throws OrderNotListed */
    public function handle(MarketOrder $order): MarketOrder
    {
        if ($order->status !== MarketOrder::LISTED) {
            throw OrderNotListed::create();
        }

        return $this->trading->updateOrder($order, ['status' => MarketOrder::SOLD, 'resolved_at' => now()]);
    }
}
