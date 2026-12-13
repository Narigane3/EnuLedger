import { economyChartGeometry, signedKamas } from '@/domain/economy';
import type { OverviewMonth } from '@/domain/economy';
import { monthLabel } from '@/domain/purchases';

/**
 * Per month: the stuff result (money spent below the zero line) and the trading result as bars, and the
 * cumulative overall result as a line. Inline SVG with theme colours; a table for screen readers.
 */
export default function EconomyChart({ months }: { months: OverviewMonth[] }) {
    if (months.length === 0) {
        return (
            <p className="rounded-xl border border-dashed p-6 text-sm text-muted-foreground">
                Pas encore d&apos;opérations enregistrées sur cette période.
            </p>
        );
    }

    const geometry = economyChartGeometry(months);
    const last = geometry.cumulative[geometry.cumulative.length - 1] ?? 0;

    return (
        <figure className="space-y-2">
            <svg
                viewBox={`0 0 ${geometry.width} ${geometry.height}`}
                role="img"
                aria-label={`Résultat par mois : stuff, négoce et cumul. Cumul actuel : ${signedKamas(last)}.`}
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
                    <g key={bar.month}>
                        <rect
                            x={bar.stuff.x}
                            y={bar.stuff.y}
                            width={bar.stuff.width}
                            height={bar.stuff.height}
                            rx={2}
                            className="fill-primary/70"
                        >
                            <title>{`${monthLabel(bar.month)}, stuff : ${signedKamas(bar.stuff.value)}`}</title>
                        </rect>
                        <rect
                            x={bar.trading.x}
                            y={bar.trading.y}
                            width={bar.trading.width}
                            height={bar.trading.height}
                            rx={2}
                            className={
                                bar.trading.value >= 0
                                    ? 'fill-green-600/70'
                                    : 'fill-red-600/70'
                            }
                        >
                            <title>{`${monthLabel(bar.month)}, négoce : ${signedKamas(bar.trading.value)}`}</title>
                        </rect>
                        <text
                            x={bar.stuff.x + bar.stuff.width}
                            y={geometry.height - 8}
                            textAnchor="middle"
                            className="fill-muted-foreground text-[10px]"
                        >
                            {monthLabel(bar.month)}
                        </text>
                    </g>
                ))}
                <polyline
                    points={geometry.linePoints}
                    fill="none"
                    strokeWidth={2}
                    className="stroke-foreground"
                />
            </svg>
            <figcaption className="flex flex-wrap gap-4 text-xs text-muted-foreground">
                <span>
                    <span className="mr-1 inline-block size-2 rounded-sm bg-primary/70" />
                    Stuff (dépense sous la ligne)
                </span>
                <span>
                    <span className="mr-1 inline-block size-2 rounded-sm bg-green-600/70" />
                    Négoce en gain
                </span>
                <span>
                    <span className="mr-1 inline-block size-2 rounded-sm bg-red-600/70" />
                    Négoce en perte
                </span>
                <span>
                    <span className="mr-1 inline-block h-0.5 w-4 bg-foreground align-middle" />
                    Résultat cumulé
                </span>
            </figcaption>
            <table className="sr-only">
                <caption>Résultat économique par mois</caption>
                <thead>
                    <tr>
                        <th scope="col">Mois</th>
                        <th scope="col">Stuff, coût net</th>
                        <th scope="col">Négoce, résultat net</th>
                        <th scope="col">Résultat du mois</th>
                        <th scope="col">Cumul</th>
                    </tr>
                </thead>
                <tbody>
                    {months.map((month, index) => (
                        <tr key={month.month}>
                            <th scope="row">{monthLabel(month.month)}</th>
                            <td>{signedKamas(-month.stuffNet)}</td>
                            <td>{signedKamas(month.tradingNet)}</td>
                            <td>{signedKamas(month.total)}</td>
                            <td>{signedKamas(geometry.cumulative[index])}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </figure>
    );
}
