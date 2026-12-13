<?php

namespace App\Domain\Stats;

/**
 * Result of SetStatsCalculator. toArray() is the shape sent to the frontend.
 */
final readonly class SetStats
{
    /**
     * @param  list<StatTotal>  $totals  sorted by group then stat name, zero-only rows omitted
     * @param  array{required: int, requiredBy: array{itemId: int, name: string, level: int}|null, reference: int, mode: string, target: int|null, targetWarning: bool}  $level
     * @param  list<array{gameSetId: int, name: string, owned: int, total: int, ownedItems: list<array{itemId: int, name: string}>, missingPieces: list<array{catalogItemId: int, name: string, level: int}>, activeTier: int|null, activeEffects: list<array{stat: string, value: int}>, nextTier: int|null, nextGain: list<array{stat: string, delta: int}>}>  $panoplies
     * @param  list<ItemConstraints>  $constraints  only items that have at least one constraint result
     */
    public function __construct(
        public StatsView $view,
        public ValueMode $valueMode,
        public int $unlinkedCount,
        public array $totals,
        public array $level,
        public array $panoplies,
        public array $constraints,
    ) {}

    public function failing(): int
    {
        return array_sum(array_map(fn (ItemConstraints $c) => $c->failing(), $this->constraints));
    }

    /** @return array<string, int> stat => total, for snapshots and comparison */
    public function totalsByStat(): array
    {
        $by = [];
        foreach ($this->totals as $total) {
            $by[$total->stat] = $total->total();
        }

        return $by;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'view' => $this->view->value,
            'valueMode' => $this->valueMode->value,
            'unlinkedCount' => $this->unlinkedCount,
            'totals' => array_map(fn (StatTotal $t) => $t->toArray(), $this->totals),
            'level' => $this->level,
            'panoplies' => $this->panoplies,
            'constraints' => array_map(fn (ItemConstraints $c) => $c->toArray(), $this->constraints),
            'failing' => $this->failing(),
        ];
    }
}
