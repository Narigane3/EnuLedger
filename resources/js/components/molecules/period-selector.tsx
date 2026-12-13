import { router } from '@inertiajs/react';
import SegmentedControl from '@/components/molecules/segmented-control';
import { HISTORY_PERIODS } from '@/domain/trading';

export default function PeriodSelector({
    days,
    url,
    query,
}: {
    days: number;
    url: string;
    query: Record<string, string | number>;
}) {
    return (
        <SegmentedControl
            label="Période"
            value={String(days)}
            options={HISTORY_PERIODS.map((period) => ({
                value: String(period),
                label: period === 365 ? '1 an' : `${period} jours`,
            }))}
            onChange={(value) =>
                router.get(
                    url,
                    { ...query, days: value },
                    { preserveState: true, preserveScroll: true },
                )
            }
        />
    );
}
