export type Reference = {
    id: number;
    name: string;
};

export type Character = {
    id: number;
    name: string;
    notes: string | null;
    breedClass: Reference;
    server: Reference;
};

export type CharacterReferences = {
    breedClasses: Reference[];
    servers: Reference[];
};

export type ServerGroup = {
    server: Reference;
    characters: Character[];
};
