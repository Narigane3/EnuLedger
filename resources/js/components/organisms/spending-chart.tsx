import { chartGeometry, monthLabel } from '@/domain/purchases';
import type { TimelineMonth } from '@/domain/purchases';
import { formatKamas } from '@/domain/sets';

/**
 * Monthly net spending (bars, a gain goes below the zero line) and cumulative net (line).
 * Inline SVG, theme colours only, with a screen-reader table as the accessible alternative.
 */
export default function SpendingChart({ months }: { months: TimelineMonth[] }) {
    if (months.length === 0) {
        return (
            <p className="rounded-xl border border-dashed p-6 text-sm text-muted-foreground">
                Pas encore de dépenses ni de ventes enregistrées.
            </p>
        );
    }

    const geometry = chartGeometry(months);
    const last = months[months.length - 1];

    return (
        <figure className="space-y-2">
            <svg
                viewBox={`0 0 ${geometry.width} ${geometry.height}`}
                role="img"
                aria-label={`Dépenses nettes par mois. Cumul actuel : ${formatKamas(last.cumulativeNet)}.`}
                className="h-auto w-full"
            >
                <line
                    x1={0}
                    x2={geometry.width}
                    y1={geometry.zeroY}
                    y2={geometry.zeroY}
                    className="stroke-border"
                />
                {geometry.bars.map((bar) => (
                    <rect
                        key={bar.month}
                        x={bar.x}
                        y={bar.y}
                        width={bar.width}
                        height={bar.height}
                        rx={3}
                        className={
                            bar.value > 0
                                ? 'fill-primary/70'
                                : 'fill-green-600/70'
                        }
                    >
                        <title>{`${monthLabel(bar.month)} : ${formatKamas(bar.value)}`}</title>
                    </rect>
                ))}
                <polyline
                    points={geometry.linePoints}
                    fill="none"
                    strokeWidth={2}
                    className="stroke-foreground"
                />
                {geometry.bars.map((bar) => (
                    <text
                        key={`label-${bar.month}`}
                        x={bar.x + bar.width / 2}
                        y={geometry.height - 8}
                        textAnchor="middle"
                        className="fill-muted-foreground text-[10px]"
                    >
                        {monthLabel(bar.month)}
                    </text>
                ))}
            </svg>
            <figcaption className="flex flex-wrap gap-4 text-xs text-muted-foreground">
                <span>
                    <span className="mr-1 inline-block size-2 rounded-sm bg-primary/70" />
                    Dépense nette du mois
                </span>
                <span>
                    <span className="mr-1 inline-block size-2 rounded-sm bg-green-600/70" />
                    Mois en gain
                </span>
                <span>
                    <span className="mr-1 inline-block h-0.5 w-4 bg-foreground align-middle" />
                    Cumul
                </span>
            </figcaption>
            <table className="sr-only">
                <caption>Dépenses nettes par mois</caption>
                <thead>
                    <tr>
                        <th scope="col">Mois</th>
                        <th scope="col">Dépensé</th>
                        <th scope="col">Revendu</th>
                        <th scope="col">Net</th>
                        <th scope="col">Cumul</th>
                    </tr>
                </thead>
                <tbody>
                    {months.map((month) => (
                        <tr key={month.month}>
                            <th scope="row">{monthLabel(month.month)}</th>
                            <td>{formatKamas(month.spent)}</td>
                            <td>{formatKamas(month.resold)}</td>
                            <td>{formatKamas(month.net)}</td>
                            <td>{formatKamas(month.cumulativeNet)}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </figure>
    );
}
