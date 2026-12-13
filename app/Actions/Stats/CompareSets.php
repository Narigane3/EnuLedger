<?php

namespace App\Actions\Stats;

use App\Actions\Economy\ComputeSetLedger;
use App\Domain\Sets\EquipmentSetRepository;
use App\Domain\Stats\SetStats;
use App\Domain\Stats\StatsView;
use App\Models\EquipmentSet;
use App\Models\User;

class CompareSets
{
    public const MIN_SETS = 2;

    public const MAX_SETS = 4;

    private const GROUP_ORDER = ['characteristics' => 0, 'combat' => 1, 'damage' => 2, 'resistance' => 3];

    public function __construct(
        private readonly EquipmentSetRepository $sets,
        private readonly ComputeSetStats $computeStats,
        private readonly ComputeSetLedger $ledger,
    ) {}

    /**
     * Side-by-side comparison of 2 to 4 of the user's own sets. Sets that belong to someone else or do not
     * exist are ignored; null when fewer than 2 (or more than 4) valid sets remain.
     *
     * @param  list<int>  $ids
     * @return array{sets: list<array<string, mixed>>, rows: list<array{stat: string, group: string, values: list<int>, bestIndexes: list<int>}>, view: string}|null
     */
    public function handle(User $user, array $ids, StatsView $view): ?array
    {
        $ids = array_values(array_unique($ids));

        if (count($ids) > self::MAX_SETS) {
            return null;
        }

        $sets = $this->sets->findOwned($user->id, $ids);

        if ($sets->count() < self::MIN_SETS) {
            return null;
        }

        /** @var list<SetStats> $stats */
        $stats = $sets->map(fn (EquipmentSet $set) => $this->computeStats->handle($set, $view))->all();

        return [
            'sets' => array_values($sets->values()->map(fn (EquipmentSet $set, int $i) => $this->summary($set, $stats[$i]))->all()),
            'rows' => $this->rows($stats),
            'view' => $view->value,
        ];
    }

    /** @return array<string, mixed> */
    private function summary(EquipmentSet $set, SetStats $stats): array
    {
        return [
            'id' => $set->id,
            'name' => $set->name,
            'characterName' => $set->character->name,
            'serverName' => $set->character->server->name,
            'requiredLevel' => $stats->level['required'],
            'referenceLevel' => $stats->level['reference'],
            'failing' => $stats->failing(),
            'netCost' => $this->ledger->handle($set)->netCost(),
            'panoplies' => array_map(fn (array $p) => [
                'name' => $p['name'],
                'owned' => $p['owned'],
                'total' => $p['total'],
                'activeTier' => $p['activeTier'],
            ], $stats->panoplies),
        ];
    }

    /**
     * @param  list<SetStats>  $stats
     * @return list<array{stat: string, group: string, values: list<int>, bestIndexes: list<int>}>
     */
    private function rows(array $stats): array
    {
        $groups = [];
        foreach ($stats as $setStats) {
            foreach ($setStats->totals as $total) {
                $groups[$total->stat] = $total->group;
            }
        }

        $rows = [];
        foreach ($groups as $stat => $group) {
            $values = array_map(fn (SetStats $s) => $s->totalsByStat()[$stat] ?? 0, $stats);
            $max = max($values);
            $best = $max > min($values) ? array_keys($values, $max, true) : [];

            $rows[] = ['stat' => $stat, 'group' => $group, 'values' => $values, 'bestIndexes' => $best];
        }

        usort($rows, fn (array $a, array $b) => [self::GROUP_ORDER[$a['group']] ?? 9, $a['stat']] <=> [self::GROUP_ORDER[$b['group']] ?? 9, $b['stat']]);

        return $rows;
    }
}
