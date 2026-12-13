import { useEffect, useRef, useState } from 'react';
import { itemSearch } from '@/routes/trading';
import { ITEM_SEARCH_DEBOUNCE_MS, ITEM_SEARCH_MIN_LENGTH } from './rules';
import type { ItemSearchResult } from './types';

/** Debounced catalogue search for the item field; cancels the previous request. */
export function useItemSearch(
    query: string,
    slot?: string,
): {
    results: ItemSearchResult[];
    searching: boolean;
} {
    const [results, setResults] = useState<ItemSearchResult[]>([]);
    const [searching, setSearching] = useState(false);
    const controller = useRef<AbortController | null>(null);

    useEffect(() => {
        const term = query.trim();

        controller.current?.abort();

        if (term.length < ITEM_SEARCH_MIN_LENGTH) {
            setResults([]);
            setSearching(false);

            return;
        }

        const timer = window.setTimeout(() => {
            const current = new AbortController();
            controller.current = current;
            setSearching(true);

            fetch(
                itemSearch({
                    query: slot ? { q: term, slot } : { q: term },
                }).url,
                {
                    signal: current.signal,
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                },
            )
                .then((response) =>
                    response.ok ? response.json() : Promise.resolve([]),
                )
                .then((data: ItemSearchResult[]) => {
                    if (!current.signal.aborted) {
                        setResults(Array.isArray(data) ? data : []);
                        setSearching(false);
                    }
                })
                .catch(() => {
                    if (!current.signal.aborted) {
                        setResults([]);
                        setSearching(false);
                    }
                });
        }, ITEM_SEARCH_DEBOUNCE_MS);

        return () => {
            window.clearTimeout(timer);
            controller.current?.abort();
        };
    }, [query, slot]);

    return { results, searching };
}
