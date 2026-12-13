import { formatKamas } from '@/domain/sets';
import { formatDate, priceChartGeometry } from '@/domain/trading';
import type { PriceObservation } from '@/domain/trading';

/**
 * Unit price over time. Inline SVG with theme colours only; the table under the chart is the
 * accessible alternative for screen readers.
 */
export default function PriceChart({
    observations,
}: {
    observations: PriceObservation[];
}) {
    if (observations.length === 0) {
        return (
            <p className="rounded-xl border border-dashed p-6 text-sm text-muted-foreground">
                Aucun prix relevé sur cette période.
            </p>
        );
    }

    const geometry = priceChartGeometry(observations);
    const first = geometry.points[0];
    const last = geometry.points[geometry.points.length - 1];

    return (
        <figure className="space-y-2">
            <svg
                viewBox={`0 0 ${geometry.width} ${geometry.height}`}
                role="img"
                aria-label={`Évolution du prix à l'unité : de ${formatKamas(first.value)} le ${formatDate(first.observedAt)} à ${formatKamas(last.value)} le ${formatDate(last.observedAt)}.`}
                className="h-auto w-full"
            >
                <line
                    x1={0}
                    x2={geometry.width}
                    y1={geometry.height - 24}
                    y2={geometry.height - 24}
                    className="stroke-border"
                />
                <polyline
                    points={geometry.polyline}
                    fill="none"
                    strokeWidth={2}
                    className="stroke-foreground"
                />
                {geometry.points.map((point) => (
                    <circle
                        key={`${point.observedAt}-${point.x}`}
                        cx={point.x}
                        cy={point.y}
                        r={3.5}
                        className="fill-primary"
                    >
                        <title>{`${formatDate(point.observedAt)} : ${formatKamas(point.value)}`}</title>
                    </circle>
                ))}
                <text
                    x={first.x}
                    y={geometry.height - 6}
                    textAnchor="start"
                    className="fill-muted-foreground text-[10px]"
                >
                    {formatDate(first.observedAt)}
                </text>
                <text
                    x={last.x}
                    y={geometry.height - 6}
                    textAnchor="end"
                    className="fill-muted-foreground text-[10px]"
                >
                    {formatDate(last.observedAt)}
                </text>
            </svg>
            <figcaption className="text-xs text-muted-foreground">
                Prix à l’unité relevés ({formatKamas(geometry.min)} à{' '}
                {formatKamas(geometry.max)} sur l’échelle).
            </figcaption>
        </figure>
    );
}
