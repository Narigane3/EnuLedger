import { useCallback, useSyncExternalStore } from 'react';
import { toast } from 'sonner';
import { parseStoredSelection, toggleSelection } from './compare';
import { COMPARE_STORAGE_KEY } from './rules';
import type { CompareSelectionItem } from './types';

/**
 * The tray content is shared by every component through one small store, persisted in
 * sessionStorage so it survives page changes. If storage is unavailable (private window,
 * blocked data) the selection simply lives in memory.
 */
let current: CompareSelectionItem[] | null = null;
const listeners = new Set<() => void>();

function read(): CompareSelectionItem[] {
    if (current === null) {
        try {
            current = parseStoredSelection(
                window.sessionStorage.getItem(COMPARE_STORAGE_KEY),
            );
        } catch {
            current = [];
        }
    }

    return current;
}

function write(next: CompareSelectionItem[]): void {
    current = next;

    try {
        window.sessionStorage.setItem(
            COMPARE_STORAGE_KEY,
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

const EMPTY: CompareSelectionItem[] = [];

export function useCompareSelection() {
    const selection = useSyncExternalStore(subscribe, read, () => EMPTY);

    const toggle = useCallback((item: CompareSelectionItem) => {
        const result = toggleSelection(read(), item);

        if (result.error) {
            toast.error(result.error);

            return;
        }

        write(result.selection);
    }, []);

    const clear = useCallback(() => write([]), []);

    return { selection, toggle, clear };
}
