<?php

namespace App\Actions\Trading;

use App\Domain\Economy\HdvTax;
use App\Domain\Economy\SettingsRepository;
use App\Domain\Trading\Exceptions\OrderNotListed;
use App\Domain\Trading\TradeItem;
use App\Domain\Trading\TradingRepository;
use App\Models\MarketOrder;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RelistOrder
{
    public function __construct(
        private readonly TradingRepository $trading,
        private readonly SettingsRepository $settings,
        private readonly RecordPriceObservation $observations,
    ) {}

    /**
     * Lists the order again at a new price: a new tax is paid and added to the previous ones.
     *
     * @throws OrderNotListed
     */
    public function handle(User $user, MarketOrder $order, int $lotPrice): MarketOrder
    {
        if ($order->status !== MarketOrder::LISTED) {
            throw OrderNotListed::create();
        }

        return DB::transaction(function () use ($user, $order, $lotPrice) {
            $rate = $this->settings->hdvTaxRate($user->id);
            $tax = HdvTax::compute($order->lots * $lotPrice, $rate);

            $order = $this->trading->updateOrder($order, [
                'lot_price' => $lotPrice,
                'tax_rate' => $rate,
                'tax_paid' => $order->tax_paid + $tax,
                'listed_at' => now(),
            ]);

            $this->observations->record(
                $order->user_id,
                $order->server_id,
                new TradeItem($order->item_key, $order->item_name, $order->catalog_item_id),
                $order->lot_size,
                $lotPrice,
                'listing',
            );

            return $order;
        });
    }
}
