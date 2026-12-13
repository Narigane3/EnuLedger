import { useCallback, useSyncExternalStore } from 'react';
import { toast } from 'sonner';
import { parseStoredSetSelection, toggleSetSelection } from './compare-sets';
import { SET_COMPARE_STORAGE_KEY } from './rules';
import type { CompareSetSelectionItem } from './types';

/**
 * Selection of sets to compare, shared by every component through one small store and persisted
 * in sessionStorage. If storage is unavailable it simply lives in memory.
 */
let current: CompareSetSelectionItem[] | null = null;
const listeners = new Set<() => void>();
const EMPTY: CompareSetSelectionItem[] = [];

function read(): CompareSetSelectionItem[] {
    if (current === null) {
        try {
            current = parseStoredSetSelection(
                window.sessionStorage.getItem(SET_COMPARE_STORAGE_KEY),
            );
        } catch {
            current = [];
        }
    }

    return current;
}

function write(next: CompareSetSelectionItem[]): void {
    current = next;

    try {
        window.sessionStorage.setItem(
            SET_COMPARE_STORAGE_KEY,
            JSON.stringify(next),
        );
    } catch {
        // Memory only.
    }

    listeners.forEach((listener) => listener());
}

function subscribe(listener: () => void): () => void {
    listeners.add(listener);

    return () => listeners.delete(listener);
}

export function useSetCompareSelection() {
    const selection = useSyncExternalStore(subscribe, read, () => EMPTY);

    const toggle = useCallback((item: CompareSetSelectionItem) => {
        const result = toggleSetSelection(read(), item);

        if (result.error) {
            toast.error(result.error);

            return;
        }

        write(result.selection);
    }, []);

    const clear = useCallback(() => write([]), []);

    return { selection, toggle, clear };
}
