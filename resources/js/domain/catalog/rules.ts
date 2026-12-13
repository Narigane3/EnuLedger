/** Delay before a typed search is sent to the server. */
export const SEARCH_DEBOUNCE_MS = 300;

/** Mirrors the server-side limits of the search. */
export const MAX_STAT_FILTERS = 5;
export const LEVEL_MIN = 1;
export const LEVEL_MAX = 200;

/** Radix selects cannot hold an empty value: this stands for "no filter". */
export const ANY_VALUE = 'any';

/** Comparison tray limits (the server accepts 2 to 4 items). */
export const COMPARE_MIN = 2;
export const COMPARE_MAX = 4;
export const COMPARE_STORAGE_KEY = 'enuledger.catalog.compare';

export const ITEM_PLACEHOLDER_URL = '/images/item-placeholder.svg';

/** Effects shown on a result card. */
export const CARD_EFFECTS_COUNT = 3;
