<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Trading\TradingRepository;
use App\Models\Character;
use App\Models\MarketOrder;
use App\Models\PriceObservation;
use App\Models\Server;
use App\Models\StockLot;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class EloquentTradingRepository implements TradingRepository
{
    public function lotsForItem(int $userId, int $serverId, string $itemKey): Collection
    {
        return StockLot::query()
            ->where('user_id', $userId)
            ->where('server_id', $serverId)
            ->where('item_key', $itemKey)
            ->where('quantity_remaining', '>', 0)
            ->orderBy('acquired_at')
            ->orderBy('id')
            ->get();
    }

    public function lotsForServer(int $userId, int $serverId): Collection
    {
        return StockLot::query()
            ->where('user_id', $userId)
            ->where('server_id', $serverId)
            ->where('quantity_remaining', '>', 0)
            ->orderBy('acquired_at')
            ->orderBy('id')
            ->get();
    }

    public function addLot(array $attributes): StockLot
    {
        return StockLot::create($attributes);
    }

    public function setLotRemaining(StockLot $lot, int $remaining): void
    {
        $lot->update(['quantity_remaining' => $remaining]);
    }

    public function addObservation(array $attributes): PriceObservation
    {
        return PriceObservation::create($attributes);
    }

    public function createOrder(array $attributes): MarketOrder
    {
        return MarketOrder::create($attributes);
    }

    public function updateOrder(MarketOrder $order, array $attributes): MarketOrder
    {
        $order->update($attributes);

        return $order;
    }

    public function ordersForServer(int $userId, int $serverId): Collection
    {
        return MarketOrder::query()
            ->where('user_id', $userId)
            ->where('server_id', $serverId)
            ->orderByDesc('listed_at')
            ->orderByDesc('id')
            ->get();
    }

    public function ordersForItem(int $userId, int $serverId, string $itemKey): Collection
    {
        return MarketOrder::query()
            ->where('user_id', $userId)
            ->where('server_id', $serverId)
            ->where('item_key', $itemKey)
            ->orderByDesc('listed_at')
            ->orderByDesc('id')
            ->get();
    }

    public function observationsForItem(int $userId, int $serverId, string $itemKey, CarbonInterface $since): Collection
    {
        return PriceObservation::query()
            ->where('user_id', $userId)
            ->where('server_id', $serverId)
            ->where('item_key', $itemKey)
            ->where('observed_at', '>=', $since)
            ->orderBy('observed_at')
            ->orderBy('id')
            ->get();
    }

    public function latestObservations(int $userId, int $serverId): Collection
    {
        return PriceObservation::query()
            ->whereIn('id', PriceObservation::query()
                ->where('user_id', $userId)
                ->where('server_id', $serverId)
                ->selectRaw('max(id)')
                ->groupBy('item_key')
                ->toBase())
            ->get()
            ->keyBy('item_key');
    }

    public function latestServerId(int $userId): ?int
    {
        $candidates = collect([
            MarketOrder::query()->where('user_id', $userId)->latest('id')->first(['server_id', 'created_at']),
            StockLot::query()->where('user_id', $userId)->latest('id')->first(['server_id', 'created_at']),
            PriceObservation::query()->where('user_id', $userId)->latest('id')->first(['server_id', 'created_at']),
        ])->filter();

        $latest = $candidates->sortByDesc(fn ($row) => $row->created_at)->first();

        return $latest?->server_id;
    }

    public function servers(): Collection
    {
        return Server::query()->orderBy('name')->get();
    }

    public function characters(int $userId): Collection
    {
        return Character::query()->where('user_id', $userId)->orderBy('name')->get();
    }

    public function findCharacter(int $userId, int $characterId): ?Character
    {
        return Character::query()->where('user_id', $userId)->find($characterId);
    }
}
