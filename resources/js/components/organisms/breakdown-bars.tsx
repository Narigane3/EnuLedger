import { shares } from '@/domain/purchases';
import type { BreakdownEntry } from '@/domain/purchases';
import { formatKamas } from '@/domain/sets';

/** Horizontal CSS bars: one row per entry, sized against the biggest one. */
export default function BreakdownBars({
    title,
    entries,
}: {
    title: string;
    entries: BreakdownEntry[];
}) {
    return (
        <section className="space-y-3">
            <h3 className="text-sm font-medium">{title}</h3>
            {entries.length === 0 ? (
                <p className="text-sm text-muted-foreground">Aucune donnée.</p>
            ) : (
                <ul className="space-y-2">
                    {shares(entries).map((entry) => (
                        <li key={entry.name} className="space-y-1">
                            <div className="flex justify-between gap-2 text-xs">
                                <span>{entry.name}</span>
                                <span className="text-muted-foreground tabular-nums">
                                    {formatKamas(entry.amount)}
                                </span>
                            </div>
                            <div
                                className="h-2 overflow-hidden rounded-full bg-muted"
                                role="presentation"
                            >
                                <div
                                    className="h-full rounded-full bg-primary/70"
                                    style={{ width: `${entry.percent}%` }}
                                />
                            </div>
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}
