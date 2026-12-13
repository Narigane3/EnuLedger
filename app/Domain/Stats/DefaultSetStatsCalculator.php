<?php

namespace App\Domain\Stats;

use App\Domain\Sets\ItemStatus;

/**
 * Pure implementation of the set statistics (see SetStatsCalculator for the rules).
 */
final class DefaultSetStatsCalculator implements SetStatsCalculator
{
    /**
     * Base AP / MP used ONLY to evaluate equipment conditions ("PA < 12") when the user typed no PA / PM base points.
     * They are not added to the displayed totals. TODO: check the real values against the game.
     */
    public const DEFAULT_BASE_PA = 6;

    public const DEFAULT_BASE_PM = 3;

    public function __construct(private readonly ConditionEvaluator $evaluator = new ConditionEvaluator) {}

    public function calculate(StatsInput $input): SetStats
    {
        $settings = $input->settings;
        $counted = $this->countedItems($input->items, $settings->view);

        // Contribution of every counted item, and the sum of all of them.
        $contributions = [];
        $itemTotals = [];
        foreach ($counted as $item) {
            $contributions[$item->setItemId] = $this->itemContribution($item, $settings->valueMode);
            $itemTotals = $this->add($itemTotals, $contributions[$item->setItemId]);
        }

        // Panoplies: counted pieces per game set, cumulative bonus tiers.
        $ownedBySet = [];
        foreach ($counted as $item) {
            if ($item->gameSetId !== null && isset($input->gameSets[$item->gameSetId])) {
                $ownedBySet[$item->gameSetId][] = $item;
            }
        }
        $panopliesTotals = [];
        foreach ($ownedBySet as $gameSetId => $pieces) {
            [, $effects] = $this->tier($input->gameSets[$gameSetId], count($pieces), $settings->valueMode);
            $panopliesTotals = $this->add($panopliesTotals, $effects);
        }

        // Typed points per column.
        $columns = ['base' => [], 'scroll' => [], 'manual' => []];
        $hasBase = [];
        foreach ($input->characteristics as $point) {
            if (! StatCatalog::isAggregable($point->stat)) {
                continue;
            }
            $column = $point->source->value;
            $columns[$column][$point->stat] = ($columns[$column][$point->stat] ?? 0) + $point->value;
            if ($point->source === CharacteristicSource::Base) {
                $hasBase[$point->stat] = true;
            }
        }
        $typed = $this->add($this->add($columns['base'], $columns['scroll']), $columns['manual']);

        $totals = $this->buildTotals($columns, $itemTotals, $panopliesTotals);

        // Level.
        $required = 0;
        $requiredBy = null;
        foreach ($counted as $item) {
            if ($item->level > $required) {
                $required = $item->level;
                $requiredBy = ['itemId' => $item->setItemId, 'name' => $item->name, 'level' => $item->level];
            }
        }
        $reference = $settings->levelMode === LevelMode::Manual && $settings->manualLevel !== null ? $settings->manualLevel : $required;
        $level = [
            'required' => $required,
            'requiredBy' => $requiredBy,
            'reference' => $reference,
            'mode' => $settings->levelMode->value,
            'target' => $settings->targetLevel,
            'targetWarning' => $settings->targetLevel !== null && $settings->targetLevel < $required,
        ];

        // Constraints: each item is checked against everything EXCEPT what it brings itself, otherwise an item
        // could satisfy its own requirement (a +40 Force item requiring Force > 99 would count its own 40), and
        // the panoplie bonus it triggers is removed for the same reason.
        $constraints = [];
        $baseContext = $this->add($this->add($typed, $itemTotals), $panopliesTotals);
        foreach ($counted as $item) {
            $context = $this->subtract($baseContext, $contributions[$item->setItemId]);
            if ($item->gameSetId !== null && isset($ownedBySet[$item->gameSetId])) {
                $set = $input->gameSets[$item->gameSetId];
                $owned = count($ownedBySet[$item->gameSetId]);
                [, $with] = $this->tier($set, $owned, $settings->valueMode);
                [, $without] = $this->tier($set, $owned - 1, $settings->valueMode);
                $context = $this->subtract($context, $this->subtract($with, $without));
            }
            foreach ([['PA', self::DEFAULT_BASE_PA], ['PM', self::DEFAULT_BASE_PM]] as [$stat, $default]) {
                if (! isset($hasBase[$stat])) {
                    $context[$stat] = ($context[$stat] ?? 0) + $default;
                }
            }

            $results = $this->evaluator->evaluate($item->conditions, $context, $reference);
            if ($item->level > $reference) {
                $results[] = new ConstraintResult(
                    ConstraintKind::Level,
                    ConstraintStatus::Fail,
                    "Niveau {$item->level}",
                    required: $item->level,
                    actual: $reference,
                    missing: $item->level - $reference,
                );
            }
            if ($results !== []) {
                $constraints[] = new ItemConstraints($item->setItemId, $item->name, $results);
            }
        }

        return new SetStats(
            $settings->view,
            $settings->valueMode,
            $input->unlinkedCount,
            $totals,
            $level,
            $this->panoplies($input, $ownedBySet, $counted),
            $constraints,
        );
    }

    /**
     * @param  list<StatsItem>  $items
     * @return list<StatsItem> counted items, each catalogue item once
     */
    private function countedItems(array $items, StatsView $view): array
    {
        $counted = [];
        $seen = [];
        foreach ($items as $item) {
            $isCounted = $view === StatsView::Actual
                ? $item->status === ItemStatus::Equipped
                : $item->status !== ItemStatus::Sold;

            if ($isCounted && ! isset($seen[$item->catalogItemId])) {
                $seen[$item->catalogItemId] = true;
                $counted[] = $item;
            }
        }

        return $counted;
    }

    /** @return array<string, int> */
    private function itemContribution(StatsItem $item, ValueMode $mode): array
    {
        $total = [];
        foreach ($item->effects as $effect) {
            if ($effect->isActive || ! StatCatalog::isAggregable($effect->stat)) {
                continue;
            }
            $total[$effect->stat] = ($total[$effect->stat] ?? 0) + $this->value($effect, $mode);
        }

        return $total;
    }

    /** Single values (value === min) are identical in every mode; a range uses min, its average or its max. */
    private function value(StatEffect $effect, ValueMode $mode): int
    {
        if ($effect->value === $effect->min) {
            return $effect->min;
        }

        return match ($mode) {
            ValueMode::Min => $effect->min,
            ValueMode::Max => $effect->value,
            ValueMode::Avg => (int) round(($effect->min + $effect->value) / 2),
        };
    }

    /**
     * Active tier (highest tier with effects whose piece count <= owned) and its effects per stat.
     * Tiers are cumulative: the tier already contains the effects of the lower ones.
     *
     * @return array{0: int|null, 1: array<string, int>}
     */
    private function tier(GameSetInfo $set, int $owned, ValueMode $mode): array
    {
        $active = null;
        foreach (array_keys($set->bonuses) as $pieces) {
            if ($pieces <= $owned && $this->tierEffects($set, $pieces, $mode) !== [] && ($active === null || $pieces > $active)) {
                $active = $pieces;
            }
        }

        return [$active, $active === null ? [] : $this->tierEffects($set, $active, $mode)];
    }

    /** @return array<string, int> */
    private function tierEffects(GameSetInfo $set, int $pieces, ValueMode $mode): array
    {
        $effects = [];
        foreach ($set->bonuses[$pieces] ?? [] as $effect) {
            if (StatCatalog::isAggregable($effect->stat)) {
                $effects[$effect->stat] = ($effects[$effect->stat] ?? 0) + $this->value($effect, $mode);
            }
        }

        return $effects;
    }

    /**
     * @param  array{base: array<string, int>, scroll: array<string, int>, manual: array<string, int>}  $columns
     * @param  array<string, int>  $items
     * @param  array<string, int>  $panoplies
     * @return list<StatTotal>
     */
    private function buildTotals(array $columns, array $items, array $panoplies): array
    {
        $stats = array_unique([
            ...array_keys($columns['base']), ...array_keys($columns['scroll']), ...array_keys($columns['manual']),
            ...array_keys($items), ...array_keys($panoplies),
        ]);

        $totals = [];
        foreach ($stats as $stat) {
            $row = new StatTotal(
                $stat,
                (string) StatCatalog::group($stat),
                $columns['base'][$stat] ?? 0,
                $columns['scroll'][$stat] ?? 0,
                $columns['manual'][$stat] ?? 0,
                $items[$stat] ?? 0,
                $panoplies[$stat] ?? 0,
            );

            if ($row->base !== 0 || $row->scroll !== 0 || $row->manual !== 0 || $row->items !== 0 || $row->panoplies !== 0) {
                $totals[] = $row;
            }
        }

        usort($totals, fn (StatTotal $a, StatTotal $b) => [StatCatalog::groupOrder($a->group), mb_strtolower($a->stat)]
            <=> [StatCatalog::groupOrder($b->group), mb_strtolower($b->stat)]);

        return $totals;
    }

    /**
     * @param  array<int, list<StatsItem>>  $ownedBySet
     * @param  list<StatsItem>  $counted
     * @return list<array{gameSetId: int, name: string, owned: int, total: int, ownedItems: list<array{itemId: int, name: string}>, missingPieces: list<array{catalogItemId: int, name: string, level: int}>, activeTier: int|null, activeEffects: list<array{stat: string, value: int}>, nextTier: int|null, nextGain: list<array{stat: string, delta: int}>}>
     */
    private function panoplies(StatsInput $input, array $ownedBySet, array $counted): array
    {
        $mode = $input->settings->valueMode;
        $countedCatalogIds = array_flip(array_map(fn (StatsItem $i) => $i->catalogItemId, $counted));

        $panels = [];
        foreach ($ownedBySet as $gameSetId => $pieces) {
            $set = $input->gameSets[$gameSetId];
            $owned = count($pieces);
            [$activeTier, $active] = $this->tier($set, $owned, $mode);

            $nextTier = null;
            foreach (array_keys($set->bonuses) as $tierPieces) {
                if ($tierPieces > $owned && $this->tierEffects($set, $tierPieces, $mode) !== [] && ($nextTier === null || $tierPieces < $nextTier)) {
                    $nextTier = $tierPieces;
                }
            }

            $gain = [];
            if ($nextTier !== null) {
                $next = $this->tierEffects($set, $nextTier, $mode);
                foreach (array_unique([...array_keys($next), ...array_keys($active)]) as $stat) {
                    $delta = ($next[$stat] ?? 0) - ($active[$stat] ?? 0);
                    if ($delta !== 0) {
                        $gain[] = ['stat' => $stat, 'delta' => $delta];
                    }
                }
                usort($gain, fn (array $a, array $b) => strcmp($a['stat'], $b['stat']));
            }

            $activeEffects = [];
            foreach ($active as $stat => $value) {
                $activeEffects[] = ['stat' => $stat, 'value' => $value];
            }
            usort($activeEffects, fn (array $a, array $b) => strcmp($a['stat'], $b['stat']));

            $missing = [];
            foreach ($set->pieces as $piece) {
                if (! isset($countedCatalogIds[$piece['catalogItemId']])) {
                    $missing[] = ['catalogItemId' => $piece['catalogItemId'], 'name' => $piece['name'], 'level' => $piece['level']];
                }
            }

            $panels[] = [
                'gameSetId' => $gameSetId,
                'name' => $set->name,
                'owned' => $owned,
                'total' => $set->itemsCount,
                'ownedItems' => array_map(fn (StatsItem $i) => ['itemId' => $i->setItemId, 'name' => $i->name], $pieces),
                'missingPieces' => $missing,
                'activeTier' => $activeTier,
                'activeEffects' => $activeEffects,
                'nextTier' => $nextTier,
                'nextGain' => $gain,
            ];
        }

        usort($panels, fn (array $a, array $b) => [$b['owned'], $a['name']] <=> [$a['owned'], $b['name']]);

        return $panels;
    }

    /**
     * @param  array<string, int>  $a
     * @param  array<string, int>  $b
     * @return array<string, int>
     */
    private function add(array $a, array $b): array
    {
        foreach ($b as $stat => $value) {
            $a[$stat] = ($a[$stat] ?? 0) + $value;
        }

        return $a;
    }

    /**
     * @param  array<string, int>  $a
     * @param  array<string, int>  $b
     * @return array<string, int>
     */
    private function subtract(array $a, array $b): array
    {
        foreach ($b as $stat => $value) {
            $a[$stat] = ($a[$stat] ?? 0) - $value;
        }

        return $a;
    }
}
