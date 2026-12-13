<?php

namespace App\Http\Requests\Sets;

use App\Domain\Stats\LevelMode;
use App\Domain\Stats\StatsView;
use App\Domain\Stats\ValueMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Every field is optional: the set page sends only what the user changed. */
class UpdateStatsSettingsRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'target_level' => ['sometimes', 'nullable', 'integer'],
            'manual_level' => ['sometimes', 'nullable', 'integer'],
            'level_mode' => ['sometimes', Rule::enum(LevelMode::class)],
            'stats_view' => ['sometimes', Rule::enum(StatsView::class)],
            'value_mode' => ['sometimes', Rule::enum(ValueMode::class)],
        ];
    }

    /** @return array{target_level?: int|null, level_mode?: LevelMode, manual_level?: int|null, stats_view?: StatsView, value_mode?: ValueMode} */
    public function toChanges(): array
    {
        $data = $this->validated();

        foreach (['level_mode' => LevelMode::class, 'stats_view' => StatsView::class, 'value_mode' => ValueMode::class] as $key => $enum) {
            if (isset($data[$key])) {
                $data[$key] = $enum::from($data[$key]);
            }
        }

        return $data;
    }
}
