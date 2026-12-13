<?php

namespace App\Domain\Stats;

final readonly class StatsSettings
{
    public function __construct(
        public StatsView $view = StatsView::Planned,
        public ValueMode $valueMode = ValueMode::Max,
        public LevelMode $levelMode = LevelMode::Computed,
        public ?int $manualLevel = null,
        public ?int $targetLevel = null,
    ) {}
}
