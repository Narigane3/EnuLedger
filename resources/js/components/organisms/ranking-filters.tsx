import { router } from '@inertiajs/react';
import SegmentedControl from '@/components/molecules/segmented-control';
import ServerSwitcher from '@/components/molecules/server-switcher';
import {
    RANKING_KINDS,
    RANKING_PERIODS,
    periodLabel,
    rankingsQuery,
} from '@/domain/economy';
import type {
    ProfessionOption,
    RankingFilters,
    RankingKind,
    Reference,
} from '@/domain/economy';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { rankings } from '@/routes/economy';

const ALL = 'all';

function visit(filters: RankingFilters): void {
    router.get(rankings().url, rankingsQuery(filters), {
        preserveState: true,
        preserveScroll: true,
    });
}

export default function RankingFiltersBar({
    filters,
    servers,
    professions,
}: {
    filters: RankingFilters;
    servers: Reference[];
    professions: ProfessionOption[];
}) {
    const current = servers.find((s) => s.id === filters.server) ?? null;

    return (
        <div className="flex flex-wrap items-end gap-4">
            <SegmentedControl<RankingKind>
                label="Classement"
                value={filters.kind}
                options={RANKING_KINDS.map((kind) => ({
                    value: kind.value,
                    label: kind.label,
                }))}
                onChange={(kind) => visit({ ...filters, kind, page: 1 })}
            />
            <ServerSwitcher
                servers={servers}
                current={current}
                url={rankings().url}
                query={rankingsQuery({ ...filters, server: null })}
            />
            {filters.kind === 'recipes' && (
                <div className="space-y-1">
                    <span className="text-xs text-muted-foreground">
                        Métier
                    </span>
                    <Select
                        value={filters.profession ?? ALL}
                        onValueChange={(value) =>
                            visit({
                                ...filters,
                                profession: value === ALL ? null : value,
                                page: 1,
                            })
                        }
                    >
                        <SelectTrigger className="w-52" aria-label="Métier">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={ALL}>
                                Tous les métiers
                            </SelectItem>
                            {professions.map((profession) => (
                                <SelectItem
                                    key={profession.key}
                                    value={profession.key}
                                >
                                    {profession.name}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>
            )}
            <SegmentedControl
                label="Période"
                value={String(filters.days)}
                options={RANKING_PERIODS.map((days) => ({
                    value: String(days),
                    label: periodLabel(days),
                }))}
                onChange={(value) =>
                    visit({ ...filters, days: Number(value), page: 1 })
                }
            />
        </div>
    );
}
