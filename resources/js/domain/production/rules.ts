import type { PriceSource, SupplyMode } from './types';

export const PRICE_SOURCES: { value: PriceSource; label: string }[] = [
    { value: 'last', label: 'Dernier relevé' },
    { value: 'avg', label: 'Moyenne de la période' },
    { value: 'stock', label: 'Prix de revient du stock' },
    { value: 'manual', label: 'Prix saisi' },
];

export const SUPPLY_MODES: { value: SupplyMode; label: string }[] = [
    { value: 'buy', label: 'Acheté' },
    { value: 'harvest', label: 'Récolté' },
    { value: 'mixed', label: 'Mixte' },
];

export const SEARCH_DEBOUNCE_MS = 300;
export const MAX_SHARE = 100;
export const DEFAULT_QUANTITY = 1;
