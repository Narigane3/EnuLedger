import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { index } from '@/routes/admin/users';
import { USER_SEARCH_DEBOUNCE_MS } from './rules';

/** Debounced search box of the user list: sends the query with an Inertia GET. */
export function useUserSearch(initial: string | null) {
    const [query, setQuery] = useState(initial ?? '');
    const timer = useRef<ReturnType<typeof setTimeout> | null>(null);

    useEffect(
        () => () => {
            if (timer.current) {
                clearTimeout(timer.current);
            }
        },
        [],
    );

    const visit = (q: string, page?: number) =>
        router.get(
            index.url(),
            { q: q || undefined, page: page && page > 1 ? page : undefined },
            { preserveState: true, preserveScroll: true, replace: true },
        );

    return {
        query,
        change: (value: string) => {
            setQuery(value);

            if (timer.current) {
                clearTimeout(timer.current);
            }

            timer.current = setTimeout(
                () => visit(value),
                USER_SEARCH_DEBOUNCE_MS,
            );
        },
        goToPage: (page: number) => visit(query, page),
    };
}
