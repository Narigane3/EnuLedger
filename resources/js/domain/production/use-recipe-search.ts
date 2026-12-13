import { router } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { index } from '@/routes/production/recipes';
import { SEARCH_DEBOUNCE_MS } from './rules';
import type { RecipeFilters } from './types';

export type RecipeSearchState = {
    profession: string;
    q: string;
    levelMin: string;
    levelMax: string;
};

export function stateFromFilters(filters: RecipeFilters): RecipeSearchState {
    return {
        profession: filters.profession ?? '',
        q: filters.q ?? '',
        levelMin: filters.level_min?.toString() ?? '',
        levelMax: filters.level_max?.toString() ?? '',
    };
}

export function stateToQuery(
    state: RecipeSearchState,
    page?: number,
): Record<string, string | number> {
    const query: Record<string, string | number> = {};

    if (state.profession !== '') {
        query.profession = state.profession;
    }

    if (state.q.trim() !== '') {
        query.q = state.q.trim();
    }

    if (state.levelMin !== '') {
        query.level_min = Number(state.levelMin);
    }

    if (state.levelMax !== '') {
        query.level_max = Number(state.levelMax);
    }

    if (page !== undefined && page > 1) {
        query.page = page;
    }

    return query;
}

/** Search form state of the recipe browser; text and numbers are debounced, the profession applies at once. */
export function useRecipeSearch(initial: RecipeFilters) {
    const [state, setState] = useState(() => stateFromFilters(initial));
    const current = useRef(state);
    const timer = useRef<ReturnType<typeof setTimeout> | null>(null);

    useEffect(
        () => () => {
            if (timer.current) {
                clearTimeout(timer.current);
            }
        },
        [],
    );

    const visit = useCallback((next: RecipeSearchState, page?: number) => {
        router.get(index.url(), stateToQuery(next, page), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }, []);

    const update = useCallback(
        (patch: Partial<RecipeSearchState>, immediate = false) => {
            const next = { ...current.current, ...patch };
            current.current = next;
            setState(next);

            if (timer.current) {
                clearTimeout(timer.current);
            }

            if (immediate) {
                visit(next);
            } else {
                timer.current = setTimeout(
                    () => visit(next),
                    SEARCH_DEBOUNCE_MS,
                );
            }
        },
        [visit],
    );

    return {
        state,
        update,
        goToPage: (page: number) => visit(current.current, page),
    };
}
