export type TrashedCharacter = {
    id: number;
    name: string;
    breedClass: string;
    server: string;
    deletedAt: string;
    daysLeft: number;
};

export type TrashedSet = {
    id: number;
    name: string;
    characterName: string;
    deletedAt: string;
    daysLeft: number;
};
