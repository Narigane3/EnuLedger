import { STALE_LISTING_DAYS } from '@/domain/purchases';
import { formatKamas } from '@/domain/sets';
import { DEFAULT_LOT_SIZE, PURCHASE_SOURCES } from './rules';
import type {
    ClosedOrderStatus,
    PriceChartGeometry,
    PriceObservation,
    PurchaseSource,
} from './types';

export type ProfitTone = 'gain' | 'loss' | 'neutral';

/** Price of one unit from the price of a lot. */
export function unitPrice(lotPrice: number, lotSize: number): number {
    return Math.round(lotPrice / Math.max(1, lotSize));
}

/** "3 lots de 100 (300 unités)", "5 unités". */
export function describeLots(lots: number, lotSize: number): string {
    const units = lots * lotSize;
    const unitsText = `${units.toLocaleString('fr-FR')} unité${units > 1 ? 's' : ''}`;

    return lotSize === DEFAULT_LOT_SIZE
        ? unitsText
        : `${lots.toLocaleString('fr-FR')} lot${lots > 1 ? 's' : ''} de ${lotSize.toLocaleString('fr-FR')} (${unitsText})`;
}

/**
 * Estimate of the HDV tax for a listing, shown before submitting. Same rule as the server
 * (percentage of the total listing price, rounded half up); the server stays authoritative.
 */
export function estimateTax(
    lotPrice: number,
    lots: number,
    taxRate: number,
): number {
    return Math.round((lotPrice * lots * taxRate) / 100);
}

/** Estimated net of a listing: revenue minus the tax and the cost basis of the units. */
export function estimateNet(
    lotPrice: number,
    lots: number,
    lotSize: number,
    unitCost: number,
    taxRate: number,
): number {
    return (
        lotPrice * lots -
        estimateTax(lotPrice, lots, taxRate) -
        Math.round(unitCost * lots * lotSize)
    );
}

export function profitTone(net: number | null): ProfitTone {
    if (net === null || net === 0) {
        return 'neutral';
    }

    return net > 0 ? 'gain' : 'loss';
}

/** "+12 000 K" / "−3 000 K" / "—". */
export function describeProfit(net: number | null): string {
    if (net === null) {
        return '—';
    }

    if (net === 0) {
        return formatKamas(0);
    }

    return `${net > 0 ? '+' : '−'}${formatKamas(Math.abs(net))}`;
}

export function describeMargin(percent: number | null): string {
    if (percent === null) {
        return '—';
    }

    return `${percent > 0 ? '+' : ''}${percent.toLocaleString('fr-FR', { maximumFractionDigits: 1 })} %`;
}

export function orderStatusLabel(status: ClosedOrderStatus): string {
    return status === 'sold' ? 'Vendu' : 'Retiré';
}

export function isStaleOrder(daysListed: number | null): boolean {
    return daysListed !== null && daysListed >= STALE_LISTING_DAYS;
}

/** "en vente depuis 3 jours". */
export function describeListedFor(daysListed: number | null): string {
    if (daysListed === null) {
        return '—';
    }

    if (daysListed === 0) {
        return "mis en vente aujourd'hui";
    }

    return `en vente depuis ${daysListed} jour${daysListed > 1 ? 's' : ''}`;
}

export function sourceLabel(source: string): string {
    return (
        PURCHASE_SOURCES.find(
            (entry) => entry.value === (source as PurchaseSource),
        )?.label ?? source
    );
}

export function formatDate(iso: string): string {
    return new Date(iso).toLocaleDateString('fr-FR');
}

/** "1 250 K l'unité". */
export function priceUnitLabel(lotPrice: number, lotSize: number): string {
    return `${formatKamas(unitPrice(lotPrice, lotSize))} l'unité`;
}

const PADDING = { top: 12, right: 16, bottom: 24, left: 16 };

/** Pure geometry of the price line chart (oldest observation on the left). */
export function priceChartGeometry(
    observations: PriceObservation[],
    width = 640,
    height = 220,
): PriceChartGeometry {
    const ordered = [...observations].sort(
        (a, b) =>
            new Date(a.observedAt).getTime() - new Date(b.observedAt).getTime(),
    );
    const values = ordered.map((observation) => observation.unitPrice);
    const min = Math.min(...values, 0);
    const max = Math.max(...values, 1);
    const span = max - min || 1;
    const plotWidth = width - PADDING.left - PADDING.right;
    const plotHeight = height - PADDING.top - PADDING.bottom;

    const points = ordered.map((observation, index) => ({
        x:
            PADDING.left +
            (ordered.length === 1
                ? plotWidth / 2
                : (plotWidth * index) / (ordered.length - 1)),
        y: PADDING.top + ((max - observation.unitPrice) / span) * plotHeight,
        value: observation.unitPrice,
        observedAt: observation.observedAt,
    }));

    return {
        width,
        height,
        points,
        polyline: points
            .map((point) => `${point.x.toFixed(1)},${point.y.toFixed(1)}`)
            .join(' '),
        min,
        max,
    };
}

/** First message among the given fields (server errors may be keyed by fields the form does not hold). */
export function fieldError(
    errors: Partial<Record<string, string>>,
    ...fields: string[]
): string | undefined {
    return fields.map((field) => errors[field]).find(Boolean);
}

/** First server validation message, for the error toast. */
export function firstError(errors: Record<string, string>): string {
    return Object.values(errors)[0] ?? 'Enregistrement impossible.';
}
