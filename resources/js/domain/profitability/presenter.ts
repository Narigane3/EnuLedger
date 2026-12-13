import { formatKamas } from '@/domain/sets';
import type {
    ExpectedPriceSource,
    Profitability,
    Sensitivity,
    Thresholds,
    Verdict,
    VerdictTone,
} from './types';

export function verdictLabel(verdict: Verdict): string {
    switch (verdict) {
        case 'profitable':
            return 'Rentable';
        case 'borderline':
            return 'Limite';
        case 'loss':
            return 'Déficitaire';
        default:
            return 'Inconnu';
    }
}

export function verdictTone(verdict: Verdict): VerdictTone {
    switch (verdict) {
        case 'profitable':
            return 'good';
        case 'borderline':
            return 'warn';
        case 'loss':
            return 'bad';
        default:
            return 'none';
    }
}

function formatPercent(value: number): string {
    return `${value.toLocaleString('fr-FR', { maximumFractionDigits: 1 })} %`;
}

/** "Rentable à partir de 10 %, limite à partir de 0 %". */
export function describeThresholds(thresholds: Thresholds): string {
    return `Rentable à partir de ${formatPercent(thresholds.green)} de marge, limite à partir de ${formatPercent(thresholds.amber)}, déficitaire en dessous.`;
}

export function expectedPriceSourceLabel(
    source: ExpectedPriceSource | null,
): string | null {
    if (source === 'manual') {
        return 'prix saisi';
    }

    return source === 'observation' ? 'dernier relevé de prix' : null;
}

/** "+1 200 K" / "−300 K" / "—": a margin keeps its sign, unlike a cost. */
export function describeMarginAmount(value: number | null): string {
    if (value === null) {
        return '—';
    }

    if (value === 0) {
        return formatKamas(0);
    }

    return `${value > 0 ? '+' : '−'}${formatKamas(Math.abs(value))}`;
}

export function marginTone(value: number | null): 'gain' | 'loss' | 'neutral' {
    if (value === null || value === 0) {
        return 'neutral';
    }

    return value > 0 ? 'gain' : 'loss';
}

/** "+4 500 K / heure". */
export function describePerHour(value: number | null): string {
    return value === null ? '—' : `${describeMarginAmount(value)} / heure`;
}

export type SensitivityRow = {
    key: keyof Sensitivity;
    label: string;
    margin: number;
};

/** The four ±10 % scenarios, in a fixed reading order. */
export function sensitivityRows(sensitivity: Sensitivity): SensitivityRow[] {
    return [
        {
            key: 'priceMinus10',
            label: 'Prix de vente −10 %',
            margin: sensitivity.priceMinus10,
        },
        {
            key: 'pricePlus10',
            label: 'Prix de vente +10 %',
            margin: sensitivity.pricePlus10,
        },
        {
            key: 'costMinus10',
            label: 'Coût −10 %',
            margin: sensitivity.costMinus10,
        },
        {
            key: 'costPlus10',
            label: 'Coût +10 %',
            margin: sensitivity.costPlus10,
        },
    ];
}

/** "2 prix anciens" for the banner of the ingredient table. */
export function describeStaleCount(count: number): string {
    return count === 1
        ? '1 prix ancien'
        : `${count.toLocaleString('fr-FR')} prix anciens`;
}

/** The plan is only indicative while a price is missing or the expected price is unknown. */
export function isIndicative(profitability: Profitability): boolean {
    return profitability.incomplete || profitability.verdict === 'unknown';
}
