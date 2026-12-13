export const MONTH_RANGES = [6, 12, 24] as const;
export const DEFAULT_MONTHS = 12;

export const RANKING_PERIODS = [30, 90, 365] as const;
export const DEFAULT_RANKING_DAYS = 90;

export const RANKING_KINDS = [
    { value: 'recipes', label: 'Recettes' },
    { value: 'orders', label: 'Opérations de négoce' },
] as const;
