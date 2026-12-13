import type { BreakdownEntry, ChartGeometry, TimelineMonth } from './types';

const PADDING = { top: 12, right: 12, bottom: 28, left: 12 };

/**
 * Pure geometry of the monthly chart: one bar per month for the net spending (negative = gain,
 * drawn below the zero line) and a polyline for the cumulative net. No chart library.
 */
export function chartGeometry(
    months: TimelineMonth[],
    width = 640,
    height = 220,
): ChartGeometry {
    const values = months.flatMap((m) => [m.net, m.cumulativeNet]);
    const max = Math.max(0, ...values);
    const min = Math.min(0, ...values);
    const span = max - min || 1;
    const plotHeight = height - PADDING.top - PADDING.bottom;
    const plotWidth = width - PADDING.left - PADDING.right;
    const slot = months.length > 0 ? plotWidth / months.length : plotWidth;
    const barWidth = Math.min(48, slot * 0.6);
    const yFor = (value: number) =>
        PADDING.top + ((max - value) / span) * plotHeight;
    const zeroY = yFor(0);

    const bars = months.map((month, index) => {
        const valueY = yFor(month.net);
        const x = PADDING.left + slot * index + (slot - barWidth) / 2;

        return {
            month: month.month,
            value: month.net,
            x,
            y: Math.min(zeroY, valueY),
            width: barWidth,
            height: Math.max(1, Math.abs(zeroY - valueY)),
        };
    });

    const linePoints = months
        .map((month, index) => {
            const x = PADDING.left + slot * index + slot / 2;

            return `${x.toFixed(1)},${yFor(month.cumulativeNet).toFixed(1)}`;
        })
        .join(' ');

    return { width, height, zeroY, bars, linePoints, max, min };
}

/** Width in % of each entry relative to the biggest one (for CSS bars). */
export function shares(
    entries: BreakdownEntry[],
): { name: string; amount: number; percent: number }[] {
    const biggest = Math.max(
        1,
        ...entries.map((entry) => Math.abs(entry.amount)),
    );

    return entries.map((entry) => ({
        ...entry,
        percent: Math.round((Math.abs(entry.amount) / biggest) * 100),
    }));
}
