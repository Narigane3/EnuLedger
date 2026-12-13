import { COMPARE_MAX, COMPARE_MIN } from './rules';
import type { CompareRow, CompareSelectionItem } from './types';

export type ToggleResult = {
    selection: CompareSelectionItem[];
    /** Set when the item could not be added: the message to show. */
    error: string | null;
};

export function limitMessage(): string {
    return `Vous pouvez comparer ${COMPARE_MAX} items au maximum.`;
}

export function canCompare(selection: CompareSelectionItem[]): boolean {
    return selection.length >= COMPARE_MIN;
}

export function isSelected(
    selection: CompareSelectionItem[],
    id: number,
): boolean {
    return selection.some((item) => item.id === id);
}

/** Adds the item, or removes it when already selected. Refuses a fifth item. */
export function toggleSelection(
    selection: CompareSelectionItem[],
    item: CompareSelectionItem,
): ToggleResult {
    if (isSelected(selection, item.id)) {
        return {
            selection: selection.filter((entry) => entry.id !== item.id),
            error: null,
        };
    }

    if (selection.length >= COMPARE_MAX) {
        return { selection, error: limitMessage() };
    }

    return { selection: [...selection, item], error: null };
}

export function selectionLabel(selection: CompareSelectionItem[]): string {
    return selection.length === 1
        ? '1 item sélectionné'
        : `${selection.length} items sélectionnés`;
}

/** Ids sent to the comparison page (`ids[]`). */
export function compareIds(selection: CompareSelectionItem[]): number[] {
    return selection.map((item) => item.id);
}

/** The comparison without one of its items (ids kept in the same order). */
export function withoutItem(ids: number[], id: number): number[] {
    return ids.filter((value) => value !== id);
}

export function isBestValue(row: CompareRow, column: number): boolean {
    return row.bestIndexes.includes(column) && row.values[column] !== null;
}

/** Reads the stored selection defensively: storage can be empty, blocked or corrupted. */
export function parseStoredSelection(
    raw: string | null,
): CompareSelectionItem[] {
    if (raw === null) {
        return [];
    }

    try {
        const parsed: unknown = JSON.parse(raw);

        if (!Array.isArray(parsed)) {
            return [];
        }

        return parsed
            .filter(
                (entry): entry is CompareSelectionItem =>
                    typeof entry === 'object' &&
                    entry !== null &&
                    typeof (entry as CompareSelectionItem).id === 'number' &&
                    typeof (entry as CompareSelectionItem).name === 'string',
            )
            .slice(0, COMPARE_MAX);
    } catch {
        return [];
    }
}
