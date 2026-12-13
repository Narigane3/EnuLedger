import type { Character, ServerGroup } from './types';

/** One-line description, e.g. "Iop · Brial". */
export function describeCharacter(character: Character): string {
    return `${character.breedClass.name} · ${character.server.name}`;
}

/** Groups characters by server, servers sorted by name. */
export function groupByServer(characters: Character[]): ServerGroup[] {
    const groups = new Map<number, ServerGroup>();

    for (const character of characters) {
        const group = groups.get(character.server.id) ?? {
            server: character.server,
            characters: [],
        };

        group.characters.push(character);
        groups.set(character.server.id, group);
    }

    return [...groups.values()].sort((a, b) =>
        a.server.name.localeCompare(b.server.name, 'fr'),
    );
}
