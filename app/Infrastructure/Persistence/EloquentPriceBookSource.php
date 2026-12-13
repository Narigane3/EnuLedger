<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Production\PriceBook;
use App\Domain\Production\PriceBookSource;
use App\Domain\Production\PriceQuote;
use App\Models\PriceObservation;
use App\Models\StockLot;
use Carbon\CarbonInterface;

class EloquentPriceBookSource implements PriceBookSource
{
    public function forKeys(int $userId, int $serverId, array $keys): PriceBook
    {
        $keys = array_values(array_unique($keys));
        if ($keys === []) {
            return new PriceBook;
        }

        $last = PriceObservation::query()
            ->whereIn('id', PriceObservation::query()
                ->where('user_id', $userId)
                ->where('server_id', $serverId)
                ->whereIn('item_key', $keys)
                ->selectRaw('max(id)')
                ->groupBy('item_key')
                ->toBase())
            ->pluck('unit_price', 'item_key');

        $avg = PriceObservation::query()
            ->where('user_id', $userId)
            ->where('server_id', $serverId)
            ->whereIn('item_key', $keys)
            ->where('observed_at', '>=', now()->subDays(30))
            ->groupBy('item_key')
            ->selectRaw('item_key, avg(unit_price) as average')
            ->pluck('average', 'item_key');

        $stock = StockLot::query()
            ->where('user_id', $userId)
            ->where('server_id', $serverId)
            ->whereIn('item_key', $keys)
            ->where('quantity_remaining', '>', 0)
            ->groupBy('item_key')
            ->selectRaw('item_key, sum(quantity_remaining) as quantity, sum(quantity_remaining * unit_cost) as value')
            ->toBase()
            ->get()
            ->keyBy('item_key');

        $quotes = [];
        foreach ($keys as $key) {
            $row = $stock->get($key);
            $quantity = $row ? (int) $row->quantity : 0;

            $quotes[$key] = new PriceQuote(
                last: $last->has($key) ? (int) $last[$key] : null,
                avg: $avg->has($key) ? (int) round((float) $avg[$key]) : null,
                stockCost: $quantity > 0 ? (int) round((float) $row->value / $quantity) : null,
                stockQuantity: $quantity,
            );
        }

        return new PriceBook($quotes);
    }

    public function lastObservedAt(int $userId, int $serverId, string $key): ?CarbonInterface
    {
        return PriceObservation::query()
            ->where('user_id', $userId)
            ->where('server_id', $serverId)
            ->where('item_key', $key)
            ->latest('id')
            ->value('observed_at');
    }
}
