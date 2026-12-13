<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Sets\ItemStatus;
use App\Domain\Stats\GameSetInfo;
use App\Domain\Stats\LevelMode;
use App\Domain\Stats\Ports\SetCharacteristicRepository;
use App\Domain\Stats\Ports\SetStatsSource;
use App\Domain\Stats\StatEffect;
use App\Domain\Stats\StatsInput;
use App\Domain\Stats\StatsItem;
use App\Domain\Stats\StatsSettings;
use App\Domain\Stats\StatsView;
use App\Domain\Stats\ValueMode;
use App\Models\CatalogItem;
use App\Models\CatalogItemEffect;
use App\Models\EquipmentSet;
use App\Models\GameSet;
use App\Models\GameSetBonus;
use App\Models\SetItem;

/**
 * Adapter: loads a set, its linked catalogue entries, effects and panoplies in a constant number of queries
 * (set lines + catalogue items + effects, game sets + bonuses, panoplie pieces, characteristics).
 */
class EloquentSetStatsSource implements SetStatsSource
{
    public function __construct(private readonly SetCharacteristicRepository $characteristics) {}

    public function inputFor(EquipmentSet $set, ?StatsView $view = null, ?ValueMode $valueMode = null): StatsInput
    {
        $lines = $set->items()->with('catalogItem.effects')->get();

        $items = [];
        $unlinked = 0;

        /** @var SetItem $line */
        foreach ($lines as $line) {
            $catalogItem = $line->catalogItem;

            if ($catalogItem === null) {
                if ($line->status !== ItemStatus::Sold && ($line->name !== null || $line->estimated_price !== null || $line->purchase_price !== null || $line->sale_price !== null)) {
                    $unlinked++;
                }

                continue;
            }

            $items[] = new StatsItem(
                setItemId: $line->id,
                catalogItemId: $catalogItem->id,
                name: $line->name ?? $catalogItem->name,
                level: $catalogItem->level,
                gameSetId: $catalogItem->game_set_id,
                status: $line->status,
                effects: array_values($catalogItem->effects->map(fn (CatalogItemEffect $e) => new StatEffect(
                    $e->stat_name, $e->int_minimum, $e->int_maximum, $e->value, $e->is_active,
                ))->all()),
                conditions: $catalogItem->conditions,
            );
        }

        return new StatsInput(
            items: $items,
            characteristics: $this->characteristics->forSet($set),
            gameSets: $this->gameSets(array_values(array_unique(array_filter(array_map(fn (StatsItem $i) => $i->gameSetId, $items))))),
            settings: new StatsSettings(
                view: $view ?? StatsView::tryFrom($set->stats_view) ?? StatsView::Planned,
                valueMode: $valueMode ?? ValueMode::tryFrom($set->value_mode) ?? ValueMode::Max,
                levelMode: LevelMode::tryFrom($set->level_mode) ?? LevelMode::Computed,
                manualLevel: $set->manual_level,
                targetLevel: $set->target_level,
            ),
            unlinkedCount: $unlinked,
        );
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, GameSetInfo>
     */
    private function gameSets(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $pieces = CatalogItem::query()
            ->whereIn('game_set_id', $ids)
            ->where('category', 'equipment')
            ->where('is_active', true)
            ->orderBy('level')
            ->get(['id', 'name', 'level', 'game_set_id'])
            ->groupBy('game_set_id');

        $infos = [];

        foreach (GameSet::query()->whereIn('id', $ids)->with('bonuses')->get() as $gameSet) {
            $tiers = [];
            /** @var GameSetBonus $bonus */
            foreach ($gameSet->bonuses as $bonus) {
                $tiers[$bonus->pieces][] = new StatEffect($bonus->stat_name, $bonus->int_minimum, $bonus->int_maximum, $bonus->value);
            }

            $infos[$gameSet->id] = new GameSetInfo(
                id: $gameSet->id,
                name: $gameSet->name,
                itemsCount: $gameSet->items_count,
                bonuses: $tiers,
                pieces: array_values(($pieces[$gameSet->id] ?? collect())
                    ->map(fn (CatalogItem $p) => ['catalogItemId' => $p->id, 'name' => $p->name, 'level' => $p->level])
                    ->all()),
            );
        }

        return $infos;
    }
}
