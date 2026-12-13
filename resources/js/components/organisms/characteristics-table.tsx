import { Link } from '@inertiajs/react';
import { Search } from 'lucide-react';
import {
    describeSearch,
    groupTotals,
    missingFor,
    missingStatQuery,
    searchGain,
} from '@/domain/stats';
import type { ItemConstraints, StatTotal } from '@/domain/stats';
import { index as catalogIndex } from '@/routes/catalog';
import { cn } from '@/lib/utils';

const COLUMNS: { key: keyof StatTotal; label: string }[] = [
    { key: 'base', label: 'Base' },
    { key: 'scroll', label: 'Parchemins' },
    { key: 'manual', label: 'Manuel' },
    { key: 'items', label: 'Items' },
    { key: 'panoplies', label: 'Panoplies' },
];

function Cell({ value, strong = false }: { value: number; strong?: boolean }) {
    return (
        <td
            className={cn(
                'px-2 py-1.5 text-right tabular-nums',
                value === 0 && !strong && 'text-muted-foreground/50',
                strong && 'font-semibold',
            )}
        >
            {value}
        </td>
    );
}

/** Totals by characteristic, grouped, with where each point comes from. A row can link to a catalogue search for more. */
export default function CharacteristicsTable({
    totals,
    constraints,
    setId,
    referenceLevel,
}: {
    totals: StatTotal[];
    constraints: ItemConstraints[];
    setId: number;
    referenceLevel: number;
}) {
    const groups = groupTotals(totals);

    if (groups.length === 0) {
        return (
            <p className="rounded-xl border border-dashed p-6 text-sm text-muted-foreground">
                Aucune caractéristique à afficher : liez des lignes à des items
                du catalogue ou saisissez vos points de base.
            </p>
        );
    }

    return (
        <div className="overflow-x-auto rounded-xl border">
            <table className="w-full text-sm" data-test="stats-table">
                <thead className="bg-muted/50 text-xs text-muted-foreground">
                    <tr>
                        <th className="px-2 py-2 text-left font-medium">
                            Caractéristique
                        </th>
                        {COLUMNS.map((column) => (
                            <th
                                key={column.key}
                                className="px-2 py-2 text-right font-medium"
                            >
                                {column.label}
                            </th>
                        ))}
                        <th className="px-2 py-2 text-right font-medium">
                            Total
                        </th>
                        <th className="w-8" />
                    </tr>
                </thead>
                {groups.map((group) => (
                    <tbody key={group.key}>
                        <tr className="border-t bg-muted/30">
                            <th
                                colSpan={8}
                                className="px-2 py-1.5 text-left text-xs font-semibold"
                            >
                                {group.label}
                            </th>
                        </tr>
                        {group.totals.map((total) => {
                            const missing = missingFor(constraints, total.stat);

                            return (
                                <tr
                                    key={total.stat}
                                    className="border-t"
                                    data-test="stat-row"
                                >
                                    <th
                                        scope="row"
                                        className={cn(
                                            'px-2 py-1.5 text-left font-normal',
                                            missing > 0 &&
                                                'text-red-600 dark:text-red-400',
                                        )}
                                    >
                                        {total.stat}
                                    </th>
                                    {COLUMNS.map((column) => (
                                        <Cell
                                            key={column.key}
                                            value={Number(total[column.key])}
                                        />
                                    ))}
                                    <Cell value={total.total} strong />
                                    <td className="px-2 py-1.5 text-right">
                                        <Link
                                            href={catalogIndex({
                                                query: missingStatQuery(
                                                    total.stat,
                                                    searchGain(missing),
                                                    setId,
                                                    referenceLevel,
                                                ),
                                            })}
                                            title={describeSearch(
                                                total.stat,
                                                missing,
                                            )}
                                            aria-label={describeSearch(
                                                total.stat,
                                                missing,
                                            )}
                                            className="inline-flex text-muted-foreground hover:text-foreground"
                                        >
                                            <Search className="size-4" />
                                        </Link>
                                    </td>
                                </tr>
                            );
                        })}
                    </tbody>
                ))}
            </table>
        </div>
    );
}
