<?php

namespace App\Actions\Stats;

use App\Domain\Sets\EquipmentSetRepository;
use App\Domain\Stats\Events\EquipmentSetChanged;
use App\Domain\Stats\Exceptions\ManualLevelRequired;
use App\Domain\Stats\LevelMode;
use App\Domain\Stats\StatsView;
use App\Domain\Stats\ValueMode;
use App\Models\EquipmentSet;
use Illuminate\Support\Arr;

class UpdateSetStatsSettings
{
    private const MIN_LEVEL = 1;

    private const MAX_LEVEL = 200;

    public function __construct(private readonly EquipmentSetRepository $sets) {}

    /**
     * Partial update: only the keys present in $changes are touched. Levels are clamped to 1..200 and the
     * manual mode needs a manual level.
     *
     * @param  array{target_level?: int|null, level_mode?: LevelMode, manual_level?: int|null, stats_view?: StatsView, value_mode?: ValueMode}  $changes
     *
     * @throws ManualLevelRequired
     */
    public function handle(EquipmentSet $set, array $changes): EquipmentSet
    {
        $attributes = [];

        foreach (['target_level', 'manual_level'] as $key) {
            if (array_key_exists($key, $changes)) {
                $attributes[$key] = $changes[$key] === null ? null : max(self::MIN_LEVEL, min(self::MAX_LEVEL, (int) $changes[$key]));
            }
        }

        foreach (['level_mode', 'stats_view', 'value_mode'] as $key) {
            if (array_key_exists($key, $changes)) {
                $attributes[$key] = $changes[$key]->value;
            }
        }

        $levelMode = $attributes['level_mode'] ?? $set->level_mode;
        $manualLevel = array_key_exists('manual_level', $attributes) ? $attributes['manual_level'] : $set->manual_level;

        if ($levelMode === LevelMode::Manual->value && $manualLevel === null) {
            throw ManualLevelRequired::create();
        }

        if ($attributes === Arr::only($set->getAttributes(), array_keys($attributes))) {
            return $set;
        }

        $set = $this->sets->updateStatsSettings($set, $attributes);

        event(new EquipmentSetChanged($set->id, 'settings'));

        return $set;
    }
}
