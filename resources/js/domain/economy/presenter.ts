import { formatKamas } from '@/domain/sets';
import { RANKING_KINDS } from './rules';
import type { EconomyChartGeometry, OverviewMonth, RankingKind } from './types';

export type TotalTone = 'gain' | 'spend' | 'neutral';

/** The backend total is tradingNet - stuffNet: positive = net gain, negative = net spend. */
export function totalTone(total: number): TotalTone {
    if (total > 0) {
        return 'gain';
    }

    return total < 0 ? 'spend' : 'neutral';
}

/** "Gain net de 12 000 K", "Dépense nette de 3 000 K" or "Équilibré". */
export function describeTotal(total: number): string {
    switch (totalTone(total)) {
        case 'gain':
            return `Gain net de ${formatKamas(total)}`;
        case 'spend':
            return `Dépense nette de ${formatKamas(-total)}`;
        default:
            return 'Équilibré';
    }
}

/** A signed amount for a table cell: "+1 200 K" / "−300 K". */
export function signedKamas(value: number): string {
    if (value === 0) {
        return formatKamas(0);
    }

    return `${value > 0 ? '+' : '−'}${formatKamas(Math.abs(value))}`;
}

export function rankingKindLabel(kind: RankingKind): string {
    return RANKING_KINDS.find((k) => k.value === kind)?.label ?? kind;
}

export function periodLabel(days: number): string {
    return days === 365 ? '1 an' : `${days} jours`;
}

export function monthsLabel(months: number): string {
    return `${months} mois`;
}

/** "il y a 3 jours" for the age of the price a ranking relies on. */
export function describePriceAge(days: number | null): string {
    if (days === null) {
        return '—';
    }

    if (days === 0) {
        return "aujourd'hui";
    }

    return days === 1 ? 'il y a 1 jour' : `il y a ${days} jours`;
}

export function describeAvgDays(days: number | null): string {
    return days === null
        ? '—'
        : `${days.toLocaleString('fr-FR', { maximumFractionDigits: 1 })} j`;
}

const PADDING = { top: 12, right: 12, bottom: 28, left: 12 };

/**
 * Pure geometry of the overview chart: two bars per month (stuff net spend, trading net result) and a
 * polyline for the cumulative total. A gain is drawn above the zero line. No chart library.
 */
export function economyChartGeometry(
    months: OverviewMonth[],
    width = 720,
    height = 240,
): EconomyChartGeometry {
    const cumulative: number[] = [];
    let running = 0;

    for (const month of months) {
        running += month.total;
        cumulative.push(running);
    }

    // The stuff bar is drawn as a result: money spent on stuff goes below the line.
    const values = months.flatMap((m, index) => [
        -m.stuffNet,
        m.tradingNet,
        cumulative[index],
    ]);
    const max = Math.max(0, ...values);
    const min = Math.min(0, ...values);
    const span = max - min || 1;
    const plotHeight = height - PADDING.top - PADDING.bottom;
    const plotWidth = width - PADDING.left - PADDING.right;
    const slot = months.length > 0 ? plotWidth / months.length : plotWidth;
    const barWidth = Math.min(24, slot * 0.35);
    const yFor = (value: number) =>
        PADDING.top + ((max - value) / span) * plotHeight;
    const zeroY = yFor(0);

    const bar = (value: number, x: number) => {
        const valueY = yFor(value);

        return {
            x,
            y: Math.min(zeroY, valueY),
            width: barWidth,
            height: Math.max(1, Math.abs(zeroY - valueY)),
            value,
        };
    };

    const bars = months.map((month, index) => {
        const center = PADDING.left + slot * index + slot / 2;

        return {
            month: month.month,
            stuff: bar(-month.stuffNet, center - barWidth - 1),
            trading: bar(month.tradingNet, center + 1),
        };
    });

    const linePoints = months
        .map((_, index) => {
            const x = PADDING.left + slot * index + slot / 2;

            return `${x.toFixed(1)},${yFor(cumulative[index]).toFixed(1)}`;
        })
        .join(' ');

    return { width, height, zeroY, bars, linePoints, cumulative };
}

/** Query string of the overview page. */
export function overviewQuery(
    server: number | null,
    months: number,
): Record<string, string | number> {
    return server === null ? { months } : { server, months };
}

/** Query string of the rankings page, without the empty filters. */
export function rankingsQuery(filters: {
    kind: RankingKind;
    server: number | null;
    profession: string | null;
    days: number;
}): Record<string, string | number> {
    const query: Record<string, string | number> = {
        kind: filters.kind,
        days: filters.days,
    };

    if (filters.server !== null) {
        query.server = filters.server;
    }

    if (filters.profession) {
        query.profession = filters.profession;
    }

    return query;
}
