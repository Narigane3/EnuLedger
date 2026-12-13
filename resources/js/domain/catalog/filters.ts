import { LEVEL_MAX, LEVEL_MIN, MAX_STAT_FILTERS } from './rules';
import type {
    CatalogFilters,
    SearchState,
    StatFilter,
    StatFilterDraft,
} from './types';

export function stateFromFilters(filters: CatalogFilters): SearchState {
    return {
        q: filters.q ?? '',
        levelMin: filters.level_min?.toString() ?? '',
        levelMax: filters.level_max?.toString() ?? '',
        slot: filters.slot,
        type: filters.type?.toString() ?? null,
        set: filters.set,
        stats: filters.stats.map((s) => ({ stat: s.stat, min: String(s.min) })),
        sort: filters.sort,
        forSet: filters.for_set,
    };
}

function toNumber(value: string): number | null {
    const parsed = Number.parseInt(value, 10);

    return Number.isFinite(parsed) ? parsed : null;
}

function clampLevel(value: string): number | null {
    const parsed = toNumber(value);

    if (parsed === null) {
        return null;
    }

    return Math.min(LEVEL_MAX, Math.max(LEVEL_MIN, parsed));
}

/** Only complete rows (a stat and a numeric minimum) take part in the search. */
export function completeStatFilters(drafts: StatFilterDraft[]): StatFilter[] {
    return drafts
        .map((draft) => ({ stat: draft.stat, min: toNumber(draft.min) }))
        .filter((row): row is StatFilter => row.stat !== '' && row.min !== null)
        .slice(0, MAX_STAT_FILTERS);
}

/**
 * Flat query-string object for the catalogue GET. Stat filters use explicit
 * `stats[i][stat]` / `stats[i][min]` keys, the shape Laravel parses into a list of rows.
 */
export function stateToQuery(
    state: SearchState,
    page?: number,
): Record<string, string | number> {
    const query: Record<string, string | number> = {};
    const q = state.q.trim();
    const levelMin = clampLevel(state.levelMin);
    const levelMax = clampLevel(state.levelMax);

    if (q !== '') {
        query.q = q;
    }

    if (levelMin !== null) {
        query.level_min = levelMin;
    }

    if (levelMax !== null) {
        query.level_max = levelMax;
    }

    if (state.slot) {
        query.slot = state.slot;
    }

    if (state.type) {
        query.type = state.type;
    }

    if (state.set !== null) {
        query.set = state.set;
    }

    completeStatFilters(state.stats).forEach((row, index) => {
        query[`stats[${index}][stat]`] = row.stat;
        query[`stats[${index}][min]`] = row.min;
    });

    if (state.sort) {
        query.sort = state.sort;
    }

    if (state.forSet !== null) {
        query.for_set = state.forSet;
    }

    if (page !== undefined && page > 1) {
        query.page = page;
    }

    return query;
}

export function countActiveFilters(state: SearchState): number {
    return (
        [
            state.q.trim() !== '',
            clampLevel(state.levelMin) !== null,
            clampLevel(state.levelMax) !== null,
            state.slot !== null,
            state.type !== null,
            state.set !== null,
        ].filter(Boolean).length + completeStatFilters(state.stats).length
    );
}

export function addStatFilter(state: SearchState): SearchState {
    if (state.stats.length >= MAX_STAT_FILTERS) {
        return state;
    }

    return { ...state, stats: [...state.stats, { stat: '', min: '' }] };
}

export function updateStatFilter(
    state: SearchState,
    index: number,
    patch: Partial<StatFilterDraft>,
): SearchState {
    return {
        ...state,
        stats: state.stats.map((row, i) =>
            i === index ? { ...row, ...patch } : row,
        ),
    };
}

export function removeStatFilter(
    state: SearchState,
    index: number,
): SearchState {
    return { ...state, stats: state.stats.filter((_, i) => i !== index) };
}

/** Clears every filter but keeps the chosen sort and the "add to set" mode. */
export function resetFilters(state: SearchState): SearchState {
    return {
        q: '',
        levelMin: '',
        levelMax: '',
        slot: null,
        type: null,
        set: null,
        stats: [],
        sort: state.sort,
        forSet: state.forSet,
    };
}

/** Leaves the "add to set" mode but keeps every other filter. */
export function leaveTargetSet(state: SearchState): SearchState {
    return { ...state, forSet: null };
}
