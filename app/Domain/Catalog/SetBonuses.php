<?php

namespace App\Domain\Catalog;

use App\Models\GameSetBonus;
use Illuminate\Support\Collection;

/** Groups the bonuses of a set by the number of pieces worn. */
final class SetBonuses
{
    /**
     * @param  Collection<int, GameSetBonus>  $bonuses
     * @return array<int, array{pieces: int, effects: list<string>}>
     */
    public static function group(Collection $bonuses): array
    {
        return $bonuses->groupBy('pieces')
            ->map(fn (Collection $group, $pieces) => [
                'pieces' => (int) $pieces,
                'effects' => array_values($group->map(fn (GameSetBonus $bonus) => $bonus->formatted)->all()),
            ])
            ->sortBy('pieces')
            ->values()
            ->all();
    }
}
