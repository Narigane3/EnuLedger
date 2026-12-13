import { formatKamas } from '@/domain/sets';
import { STALE_LISTING_DAYS } from './rules';
import type { PurchaseLine, WatchlistItem } from './types';

export function priorityLabel(priority: number | null): string {
    switch (priority) {
        case 1:
            return 'Haute';
        case 2:
            return 'Moyenne';
        case 3:
            return 'Basse';
        default:
            return '—';
    }
}

export function lineTitle(line: {
    name: string | null;
    slotName: string;
}): string {
    return line.name ?? `Emplacement libre (${line.slotName})`;
}

/** Anchor of an item row on the set page (see set-item-row). */
export function itemAnchor(setItemId: number): string {
    return `#item-${setItemId}`;
}

/** "+12 000 K par rapport à l'estimation", "−3 000 K ..." or "Conforme à l'estimation". */
export function describeGap(actual: number, estimated: number | null): string {
    if (estimated === null) {
        return `Prix d'achat enregistré : ${formatKamas(actual)}`;
    }

    const gap = actual - estimated;

    if (gap === 0) {
        return "Conforme à l'estimation";
    }

    const sign = gap > 0 ? '+' : '−';

    return `${sign}${formatKamas(Math.abs(gap))} par rapport à l'estimation`;
}

export function isStaleListing(item: WatchlistItem): boolean {
    return item.daysListed !== null && item.daysListed >= STALE_LISTING_DAYS;
}

/** "en vente depuis 3 jours". */
export function describeListingAge(daysListed: number | null): string {
    if (daysListed === null) {
        return 'date inconnue';
    }

    if (daysListed === 0) {
        return "mis en vente aujourd'hui";
    }

    return `en vente depuis ${daysListed} jour${daysListed > 1 ? 's' : ''}`;
}

export function describeUnpriced(count: number): string | undefined {
    if (count === 0) {
        return undefined;
    }

    return `${count} ligne${count > 1 ? 's' : ''} sans prix estimé (comptée${count > 1 ? 's' : ''} pour 0 K)`;
}

export function unaffordableCount(lines: PurchaseLine[]): number {
    return lines.filter((line) => !line.affordable).length;
}

/** "nov. 2026" from "2026-11". */
export function monthLabel(month: string): string {
    const [year, number] = month.split('-').map(Number);

    return new Date(year, (number ?? 1) - 1, 1).toLocaleDateString('fr-FR', {
        month: 'short',
        year: 'numeric',
    });
}
