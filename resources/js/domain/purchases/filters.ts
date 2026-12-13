import type { PurchaseFilters, PurchaseOptions } from './types';

export type PurchaseQuery = Record<string, string | number>;

/** Only the filters that are set, as the query string the page reads. */
export function toQuery(filters: PurchaseFilters): PurchaseQuery {
    const query: PurchaseQuery = {};

    if (filters.character !== null) {
        query.character = filters.character;
    }

    if (filters.set !== null) {
        query.set = filters.set;
    }

    if (filters.sort) {
        query.sort = filters.sort;
    }

    if (filters.budget !== null) {
        query.budget = filters.budget;
    }

    return query;
}

/** Changing the character clears a set that belongs to another character. */
export function withCharacter(
    filters: PurchaseFilters,
    character: number | null,
    options: PurchaseOptions,
): PurchaseFilters {
    const set = options.sets.find((candidate) => candidate.id === filters.set);
    const keepSet =
        set !== undefined &&
        (character === null || set.characterId === character);

    return { ...filters, character, set: keepSet ? filters.set : null };
}

/** Sets that can be picked given the character filter. */
export function setsFor(
    filters: PurchaseFilters,
    options: PurchaseOptions,
): PurchaseOptions['sets'] {
    return filters.character === null
        ? options.sets
        : options.sets.filter((set) => set.characterId === filters.character);
}
