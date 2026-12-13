import type { ItemStatus } from './types';

export const STATUS_ORDER: ItemStatus[] = [
    'to_buy',
    'bought',
    'equipped',
    'for_sale',
    'sold',
];

export const STATUS_LABELS: Record<ItemStatus, string> = {
    to_buy: 'À acheter',
    bought: 'Acheté',
    equipped: 'Équipé',
    for_sale: 'En vente',
    sold: 'Vendu',
};

export type StatusTone = 'neutral' | 'info' | 'success' | 'warning' | 'done';

export const STATUS_TONES: Record<ItemStatus, StatusTone> = {
    to_buy: 'neutral',
    bought: 'info',
    equipped: 'success',
    for_sale: 'warning',
    sold: 'done',
};

/** Mirrors App\Domain\Sets\ItemStatusMachine: "sold" is only reachable from "for_sale". */
export function canTransition(from: ItemStatus, to: ItemStatus): boolean {
    return from === to || to !== 'sold' || from === 'for_sale';
}

export function allowedStatuses(from: ItemStatus): ItemStatus[] {
    return STATUS_ORDER.filter((to) => canTransition(from, to));
}
