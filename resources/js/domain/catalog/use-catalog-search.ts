import { router } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { index } from '@/routes/catalog';
import {
    addStatFilter,
    leaveTargetSet,
    removeStatFilter,
    resetFilters,
    stateFromFilters,
    stateToQuery,
    updateStatFilter,
} from './filters';
import { SEARCH_DEBOUNCE_MS } from './rules';
import type { CatalogFilters, SearchState, StatFilterDraft } from './types';

/**
 * Keeps the search form state and sends it to the server with an Inertia GET
 * (text and number inputs are debounced, selects apply at once).
 */
export function useCatalogSearch(initial: CatalogFilters) {
    const [state, setState] = useState<SearchState>(() =>
        stateFromFilters(initial),
    );
    const timer = useRef<ReturnType<typeof setTimeout> | null>(null);

    useEffect(
        () => () => {
            if (timer.current) {
                clearTimeout(timer.current);
            }
        },
        [],
    );

    const visit = useCallback((next: SearchState, page?: number) => {
        router.get(index.url(), stateToQuery(next, page), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }, []);

    const change = useCallback(
        (next: SearchState, debounced = false) => {
            setState(next);

            if (timer.current) {
                clearTimeout(timer.current);
            }

            if (debounced) {
                timer.current = setTimeout(
                    () => visit(next),
                    SEARCH_DEBOUNCE_MS,
                );
            } else {
                visit(next);
            }
        },
        [visit],
    );

    return {
        state,
        setQuery: (q: string) => change({ ...state, q }, true),
        setLevelMin: (levelMin: string) => change({ ...state, levelMin }, true),
        setLevelMax: (levelMax: string) => change({ ...state, levelMax }, true),
        setSlot: (slot: string | null) => change({ ...state, slot }),
        setType: (type: string | null) => change({ ...state, type }),
        setSort: (sort: string | null) => change({ ...state, sort }),
        clearSet: () => change({ ...state, set: null }),
        leaveTargetSet: () => change(leaveTargetSet(state)),
        addStat: () => setState(addStatFilter(state)),
        updateStat: (position: number, patch: Partial<StatFilterDraft>) =>
            change(updateStatFilter(state, position, patch), 'min' in patch),
        removeStat: (position: number) =>
            change(removeStatFilter(state, position)),
        reset: () => change(resetFilters(state)),
        goToPage: (page: number) => visit(state, page),
    };
}
