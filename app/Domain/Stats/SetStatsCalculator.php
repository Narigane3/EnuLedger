<?php

namespace App\Domain\Stats;

/**
 * Pure domain service (no database, no framework). Implemented by agent A.
 *
 * Rules (CDC §5.10):
 * - Counted items: view Planned = every item whose status is not Sold; view Actual = only Equipped.
 * - An item's effects add to the totals unless isActive; a ranged effect uses min / avg / max per ValueMode
 *   (single values, where value === min, are identical in all modes; avg of a range = (min + max) / 2).
 * - Only whitelisted stats (see StatCatalog) are aggregated; text effects are ignored.
 * - A catalogue item counts once per set even if the line is duplicated.
 * - Panoplies: pieces owned = counted items of that panoplie; bonus tiers are cumulative, the active effects are
 *   the highest tier <= owned pieces (added to the "panoplies" column); nextTier = the following tier with the gain
 *   (per stat, tier effects minus current effects).
 * - Level: required = max level of counted items (requiredBy = that item); reference = manual level in manual mode,
 *   else the required level; targetWarning = target level set and lower than required.
 * - Constraints: every counted item's conditions are evaluated by ConditionEvaluator against the totals WITHOUT that
 *   item's own contribution (and without the panoplie bonuses it triggers), the reference level and the PA/PM totals.
 */
interface SetStatsCalculator
{
    public function calculate(StatsInput $input): SetStats;
}
