import { formatKamas } from '@/domain/sets/kamas';
import type { Ledger, NetTone, SetLedger } from './types';

/** Step of the tax rate field (2 decimals, mirrors the server rule). */
export const HDV_TAX_RATE_STEP = 0.01;

export const LEDGER_LABELS = {
    invested: 'Investi',
    realizedResale: 'Revendu (réalisé)',
    taxesPaid: 'Taxes HDV',
    netCost: 'Coût net',
    theoreticalValue: 'En vente (théorique)',
    projectedNetCost: 'Coût net projeté',
} as const;

/** Positive net cost is money lost, negative is a gain. */
export function netTone(netCost: number): NetTone {
    if (netCost > 0) {
        return 'cost';
    }

    return netCost < 0 ? 'gain' : 'neutral';
}

/** "Coût de 2 400 K", "Gain de 17 600 K" or "Équilibré". */
export function describeNet(netCost: number): string {
    switch (netTone(netCost)) {
        case 'cost':
            return `Coût de ${formatKamas(netCost)}`;
        case 'gain':
            return `Gain de ${formatKamas(-netCost)}`;
        default:
            return 'Équilibré';
    }
}

function formatRate(rate: number): string {
    return `${rate.toLocaleString('fr-FR', { maximumFractionDigits: 2 })} %`;
}

/** "Taxe HDV 2 % : 2 400 K". */
export function describeTax(taxPaid: number, taxRate?: number | null): string {
    const rate = taxRate == null ? '' : ` ${formatRate(taxRate)}`;

    return `Taxe HDV${rate} : ${formatKamas(taxPaid)}`;
}

/** Line under a sale price: what the sale brings back once taxes are deducted. */
export function describeNetResale(
    status: 'for_sale' | 'sold',
    netResale: number | null,
): string {
    const net = formatKamas(netResale);

    return status === 'sold'
        ? `Net réalisé : ${net}`
        : `Net théorique : ${net}`;
}

export function findSetLedger(
    setLedgers: SetLedger[],
    setId: number,
): Ledger | undefined {
    return setLedgers.find((ledger) => ledger.setId === setId);
}

export function hasActivity(ledger: Ledger): boolean {
    return (
        ledger.invested !== 0 ||
        ledger.taxesPaid !== 0 ||
        ledger.theoreticalValue !== 0 ||
        ledger.realizedResale !== 0
    );
}
