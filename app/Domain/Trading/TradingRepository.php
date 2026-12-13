<?php

namespace App\Domain\Trading;

use App\Models\Character;
use App\Models\MarketOrder;
use App\Models\PriceObservation;
use App\Models\Server;
use App\Models\StockLot;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/** Port: persistence of the trading module (stock lots, market orders, price observations). Prices are per server. */
interface TradingRepository
{
    /** @return Collection<int, StockLot> lots with units left, oldest first */
    public function lotsForItem(int $userId, int $serverId, string $itemKey): Collection;

    /** @return Collection<int, StockLot> every lot with units left, oldest first */
    public function lotsForServer(int $userId, int $serverId): Collection;

    /** @param array<string, mixed> $attributes */
    public function addLot(array $attributes): StockLot;

    public function setLotRemaining(StockLot $lot, int $remaining): void;

    /** @param array<string, mixed> $attributes */
    public function addObservation(array $attributes): PriceObservation;

    /** @param array<string, mixed> $attributes */
    public function createOrder(array $attributes): MarketOrder;

    /** @param array<string, mixed> $attributes */
    public function updateOrder(MarketOrder $order, array $attributes): MarketOrder;

    /** @return Collection<int, MarketOrder> every order of the server, newest first */
    public function ordersForServer(int $userId, int $serverId): Collection;

    /** @return Collection<int, MarketOrder> newest first */
    public function ordersForItem(int $userId, int $serverId, string $itemKey): Collection;

    /** @return Collection<int, PriceObservation> oldest first */
    public function observationsForItem(int $userId, int $serverId, string $itemKey, CarbonInterface $since): Collection;

    /** @return Collection<string, PriceObservation> the latest observation of each item, keyed by item key */
    public function latestObservations(int $userId, int $serverId): Collection;

    /** Server of the user's most recent trading activity, if any. */
    public function latestServerId(int $userId): ?int;

    /** @return Collection<int, Server> */
    public function servers(): Collection;

    /** @return Collection<int, Character> */
    public function characters(int $userId): Collection;

    public function findCharacter(int $userId, int $characterId): ?Character;
}
