<?php

namespace App\Actions\Production;

use App\Domain\Production\Exceptions\PlanAlreadyCrafted;
use App\Domain\Production\Exceptions\PlanIncomplete;
use App\Domain\Production\LineInput;
use App\Domain\Production\PriceSource;
use App\Domain\Production\ProductionCostCalculator;
use App\Domain\Production\ProductionRepository;
use App\Domain\Production\SupplyMode;
use App\Domain\Trading\ItemKey;
use App\Domain\Trading\StockBook;
use App\Domain\Trading\StockEntry;
use App\Domain\Trading\TradingRepository;
use App\Models\ProductionPlan;
use App\Models\ProductionPlanLine;
use App\Models\StockLot;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CompleteProductionPlan
{
    public function __construct(
        private readonly ProductionRepository $plans,
        private readonly TradingRepository $trading,
        private readonly ComputePlanCost $computeCost,
    ) {}

    /**
     * Marks the plan as crafted: the ingredients that are in stock leave it (oldest lots first, only for the part
     * that is bought, harvested units are not tracked) and the product enters the stock as a "craft" lot at the
     * plan's unit cost. Missing ingredient stock is not an error: it may have been bought outside the app.
     *
     * @return array{lot: StockLot, consumed: int} units of ingredients taken out of the stock
     *
     * @throws PlanAlreadyCrafted
     * @throws PlanIncomplete
     */
    public function handle(User $user, ProductionPlan $plan): array
    {
        if ($plan->status === ProductionPlan::CRAFTED) {
            throw PlanAlreadyCrafted::create();
        }

        $lines = $this->plans->lines($plan);
        $computed = $this->computeCost->handle($plan, $lines);
        $cost = $computed['cost'];

        if ($cost->incomplete) {
            throw PlanIncomplete::create($cost->missingCount);
        }

        return DB::transaction(function () use ($user, $plan, $lines, $computed, $cost) {
            $consumed = 0;

            foreach ($lines as $line) {
                /** @var ProductionPlanLine $line */
                $lineCost = $cost->line($line->id);
                if ($lineCost->crafted) {
                    continue;
                }

                $input = new LineInput($line->id, $computed['keys'][$line->id], $line->name, $line->quantity_per_unit, PriceSource::Last, SupplyMode::tryFrom($line->supply_mode) ?? SupplyMode::Buy, $line->harvested_share);
                $needed = ProductionCostCalculator::boughtQuantity($input, $lineCost->totalQuantity);
                $consumed += $this->consume($user->id, $plan->server_id, $computed['keys'][$line->id], $needed);
            }

            $item = $plan->item;
            $lot = $this->trading->addLot([
                'user_id' => $user->id,
                'server_id' => $plan->server_id,
                'character_id' => null,
                'item_key' => ItemKey::for($item->id, $item->name),
                'item_name' => $item->name,
                'catalog_item_id' => $item->id,
                'quantity_initial' => $plan->quantity,
                'quantity_remaining' => $plan->quantity,
                'unit_cost' => $cost->unitCost,
                'source' => 'craft',
                'acquired_at' => now(),
            ]);

            $this->plans->updatePlan($plan, ['status' => ProductionPlan::CRAFTED, 'crafted_at' => now()]);

            return ['lot' => $lot, 'consumed' => $consumed];
        });
    }

    private function consume(int $userId, int $serverId, string $key, int $units): int
    {
        if ($units < 1) {
            return 0;
        }

        $lots = $this->trading->lotsForItem($userId, $serverId, $key);
        $book = new StockBook($lots->map(fn (StockLot $lot) => new StockEntry($lot->id, $lot->quantity_remaining, $lot->unit_cost))->all());
        $take = min($units, $book->quantity());

        if ($take < 1) {
            return 0;
        }

        foreach ($book->take($take)->consumptions as $lotId => $taken) {
            $lot = $lots->firstWhere('id', $lotId);
            if ($lot !== null) {
                $this->trading->setLotRemaining($lot, $lot->quantity_remaining - $taken);
            }
        }

        return $take;
    }
}
