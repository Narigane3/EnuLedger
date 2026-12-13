import { SET_COMPARE_MAX, SET_COMPARE_MIN } from './rules';
import type { CompareSetRow, CompareSetSelectionItem } from './types';

export type SetToggleResult = {
    selection: CompareSetSelectionItem[];
    error: string | null;
};

export function canCompareSets(selection: CompareSetSelectionItem[]): boolean {
    return selection.length >= SET_COMPARE_MIN;
}

export function isSetSelected(
    selection: CompareSetSelectionItem[],
    id: number,
): boolean {
    return selection.some((item) => item.id === id);
}

export function setLimitMessage(): string {
    return `Vous pouvez comparer ${SET_COMPARE_MAX} ensembles au maximum.`;
}

/** Adds the set, or removes it when already selected. Refuses a fifth one. */
export function toggleSetSelection(
    selection: CompareSetSelectionItem[],
    item: CompareSetSelectionItem,
): SetToggleResult {
    if (isSetSelected(selection, item.id)) {
        return {
            selection: selection.filter((entry) => entry.id !== item.id),
            error: null,
        };
    }

    if (selection.length >= SET_COMPARE_MAX) {
        return { selection, error: setLimitMessage() };
    }

    return { selection: [...selection, item], error: null };
}

/** Query of sets.compare: `ids[]` and the view. */
export function compareSetsQuery(
    ids: number[],
    view?: string,
): Record<string, string | number> {
    const query: Record<string, string | number> = {};

    ids.forEach((id, index) => {
        query[`ids[${index}]`] = id;
    });

    if (view) {
        query.view = view;
    }

    return query;
}

export function parseStoredSetSelection(
    raw: string | null,
): CompareSetSelectionItem[] {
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
                (entry): entry is CompareSetSelectionItem =>
                    typeof entry === 'object' &&
                    entry !== null &&
                    typeof (entry as CompareSetSelectionItem).id === 'number' &&
                    typeof (entry as CompareSetSelectionItem).name === 'string',
            )
            .slice(0, SET_COMPARE_MAX);
    } catch {
        return [];
    }
}

export function isBestSetValue(row: CompareSetRow, column: number): boolean {
    return row.bestIndexes.includes(column);
}

/** Difference of a column versus the first one ("+12"), null for the first column itself. */
export function differenceFromFirst(
    row: CompareSetRow,
    column: number,
): number | null {
    if (column === 0) {
        return null;
    }

    return (row.values[column] ?? 0) - (row.values[0] ?? 0);
}

/** Ids of the sets still compared once one is removed. */
export function withoutSet(ids: number[], id: number): number[] {
    return ids.filter((value) => value !== id);
}
