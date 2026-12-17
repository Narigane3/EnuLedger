import { router } from '@inertiajs/react';
import { toast } from 'sonner';
import { store as storeCatalogItem } from '@/routes/sets/catalog-items';
import { store as storeGameSet } from '@/routes/sets/game-sets';
import type { MySet } from './types';

export type SetGroup = {
    characterName: string;
    sets: MySet[];
};

/** The user's sets grouped by character, in the order the server sent them. */
export function groupSetsByCharacter(sets: MySet[]): SetGroup[] {
    const groups = new Map<string, SetGroup>();

    for (const set of sets) {
        const key = `${set.characterName}|${set.serverName}`;
        const group = groups.get(key) ?? {
            characterName: `${set.characterName} (${set.serverName})`,
            sets: [],
        };

        group.sets.push(set);
        groups.set(key, group);
    }

    return [...groups.values()];
}

function firstError(errors: Record<string, string>): string {
    return Object.values(errors)[0] ?? 'Ajout impossible.';
}

/** Adds one catalogue item to a set (the server fills the given line, else an empty line of its slot). */
export function addCatalogItemToSet(
    setId: number,
    catalogItemId: number,
    lineId?: number,
): void {
    router.post(
        storeCatalogItem.url(setId),
        lineId === undefined
            ? { catalog_item_id: catalogItemId }
            : { catalog_item_id: catalogItemId, set_item_id: lineId },
        {
            preserveScroll: true,
            preserveState: true,
            onError: (errors) => toast.error(firstError(errors)),
        },
    );
}

/** Adds every piece of a panoplie to a set; pieces that do not fit are reported by the server. */
export function addGameSetToSet(setId: number, gameSetId: number): void {
    router.post(
        storeGameSet.url(setId),
        { game_set_id: gameSetId },
        {
            preserveScroll: true,
            preserveState: true,
            onError: (errors) => toast.error(firstError(errors)),
        },
    );
}

export function addToSetLabel(targetName: string): string {
    return `Ajouter à ${targetName}`;
}
