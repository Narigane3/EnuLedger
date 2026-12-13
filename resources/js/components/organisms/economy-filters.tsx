import { router } from '@inertiajs/react';
import SegmentedControl from '@/components/molecules/segmented-control';
import ServerSwitcher from '@/components/molecules/server-switcher';
import { MONTH_RANGES, monthsLabel, overviewQuery } from '@/domain/economy';
import type { OverviewFilters, Reference } from '@/domain/economy';
import { overview } from '@/routes/economy';

export default function EconomyFilters({
    filters,
    servers,
}: {
    filters: OverviewFilters;
    servers: Reference[];
}) {
    const current = servers.find((s) => s.id === filters.server) ?? null;

    return (
        <div className="flex flex-wrap items-end gap-4">
            <ServerSwitcher
                servers={servers}
                current={current}
                url={overview().url}
                query={{ months: filters.months }}
            />
            <SegmentedControl
                label="Période"
                value={String(filters.months)}
                options={MONTH_RANGES.map((months) => ({
                    value: String(months),
                    label: monthsLabel(months),
                }))}
                onChange={(value) =>
                    router.get(
                        overview().url,
                        overviewQuery(filters.server, Number(value)),
                        { preserveState: true, preserveScroll: true },
                    )
                }
            />
        </div>
    );
}
