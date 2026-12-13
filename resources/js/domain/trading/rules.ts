import type { PurchaseSource } from './types';

/** Mirrors the server-side validation of the trading requests. */
export const LOT_SIZES = [1, 10, 100, 1000] as const;
export const DEFAULT_LOT_SIZE = 1;
export const MAX_LOTS = 100_000;
export const HISTORY_PERIODS = [30, 90, 365] as const;
export const DEFAULT_HISTORY_PERIOD = 90;
export const ITEM_SEARCH_DEBOUNCE_MS = 300;
export const ITEM_SEARCH_MIN_LENGTH = 2;
export const ITEM_NAME_MAX_LENGTH = 120;

export const PURCHASE_SOURCES: { value: PurchaseSource; label: string }[] = [
    { value: 'hdv', label: 'Achat à l’HDV' },
    { value: 'craft', label: 'Fabrication' },
    { value: 'harvest', label: 'Récolte' },
    { value: 'other', label: 'Autre' },
];
