import { router } from '@inertiajs/react';
import SegmentedControl from '@/components/molecules/segmented-control';
import {
    statsQuery,
    VALUE_MODE_OPTIONS,
    VIEW_HINTS,
    VIEW_OPTIONS,
} from '@/domain/stats';
import type { StatsView, ValueMode } from '@/domain/stats';
import { show } from '@/routes/sets/stats';

/** View (planned / actual) and value mode (min / average / max): reloads the page with the new query. */
export default function StatsViewControls({
    setId,
    view,
    valueMode,
}: {
    setId: number;
    view: StatsView;
    valueMode: ValueMode;
}) {
    const apply = (nextView: StatsView, nextMode: ValueMode) =>
        router.get(show.url(setId), statsQuery(nextView, nextMode), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });

    return (
        <div className="flex flex-wrap items-end gap-6">
            <SegmentedControl
                label="Items pris en compte"
                value={view}
                options={VIEW_OPTIONS}
                onChange={(next) => apply(next, valueMode)}
            />
            <SegmentedControl
                label="Valeur des plages (7 à 10)"
                value={valueMode}
                options={VALUE_MODE_OPTIONS}
                onChange={(next) => apply(view, next)}
            />
            <p className="pb-2 text-xs text-muted-foreground">
                {VIEW_HINTS[view]}
            </p>
        </div>
    );
}
