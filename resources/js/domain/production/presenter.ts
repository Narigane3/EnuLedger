import { formatKamas } from '@/domain/sets';
import { PRICE_SOURCES, SUPPLY_MODES } from './rules';
import type {
    ExpectedPriceSource,
    PlanStatus,
    PriceSource,
    SupplyMode,
    Verdict,
} from './types';

export function priceSourceLabel(source: PriceSource): string {
    return PRICE_SOURCES.find((s) => s.value === source)?.label ?? source;
}

export function supplyModeLabel(mode: SupplyMode): string {
    return SUPPLY_MODES.find((m) => m.value === mode)?.label ?? mode;
}

export function planStatusLabel(status: PlanStatus): string {
    return status === 'crafted' ? 'Fabriqué' : 'Planifié';
}

export function expectedPriceSourceLabel(
    source: ExpectedPriceSource | null,
): string | null {
    if (source === 'manual') {
        return 'prix saisi';
    }

    return source === 'observation' ? 'dernier relevé de prix' : null;
}

/** "12 500 K" or an explicit dash when the cost cannot be computed yet. */
export function describeUnitCost(cost: number | null): string {
    return cost === null ? '—' : formatKamas(cost);
}

export function describeMissing(count: number): string {
    return count === 1
        ? '1 ingrédient sans prix'
        : `${count.toLocaleString('fr-FR')} ingrédients sans prix`;
}

export function verdictLabel(verdict: Verdict): string {
    switch (verdict) {
        case 'craft':
            return 'Fabriquer revient moins cher';
        case 'buy':
            return 'Acheter revient moins cher';
        default:
            return 'Comparaison impossible : il manque des prix';
    }
}

export function formatDate(iso: string | null): string {
    return iso === null ? '—' : new Date(iso).toLocaleDateString('fr-FR');
}

/** The harvested share only matters in the mixed supply mode. */
export function showsHarvestedShare(mode: SupplyMode): boolean {
    return mode === 'mixed';
}
