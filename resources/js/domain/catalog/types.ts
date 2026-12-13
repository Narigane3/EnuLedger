export type StatFilter = {
    stat: string;
    min: number;
};

/** Search filters as sent by the backend (null when absent). */
export type CatalogFilters = {
    q: string | null;
    level_min: number | null;
    level_max: number | null;
    slot: string | null;
    type: number | null;
    set: number | null;
    stats: StatFilter[];
    sort: string | null;
    for_set: number | null;
};

/** A stat filter row being edited: the minimum is text until it is a valid number. */
export type StatFilterDraft = {
    stat: string;
    min: string;
};

/** Everything the search form edits (strings, because they come from inputs). */
export type SearchState = {
    q: string;
    levelMin: string;
    levelMax: string;
    slot: string | null;
    type: string | null;
    set: number | null;
    stats: StatFilterDraft[];
    sort: string | null;
    /** Set the user is adding items to ("add to set" mode), kept across every filter change. */
    forSet: number | null;
};

export type CatalogOptions = {
    slots: { slug: string; name: string }[];
    types: { id: number; name: string }[];
    stats: string[];
    sorts: { value: string; label: string }[];
};

export type SelectedSet = { id: number; name: string };

export type CatalogListItem = {
    id: number;
    name: string;
    level: number;
    type: string | null;
    slot: string | null;
    setName: string | null;
    imageUrl: string;
    effects: string[];
    inTargetSet?: boolean;
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    per_page: number;
    from: number | null;
    to: number | null;
};

export type CatalogEffect = {
    stat: string;
    formatted: string;
    min: number;
    max: number;
};

export type CatalogWeapon = {
    apCost: number | null;
    range: { min: number; max: number } | null;
    criticalHitProbability: number | null;
    criticalHitBonus: number | null;
    maxCastPerTurn: number | null;
    isWeapon: boolean;
};

export type CatalogRecipeLine = {
    name: string;
    quantity: number;
    catalogItemId: number | null;
};

export type CatalogSetPiece = {
    id: number;
    name: string;
    level: number;
    imageUrl: string;
};

export type CatalogSetBonus = {
    pieces: number;
    effects: string[];
};

export type CatalogSet = {
    id: number;
    name: string;
    level: number;
    itemsCount: number;
    bonuses: CatalogSetBonus[];
    pieces: CatalogSetPiece[];
};

export type CatalogItemDetail = {
    id: number;
    name: string;
    level: number;
    category: string;
    description: string | null;
    type: string | null;
    slot: string | null;
    imageUrl: string;
    pods: number | null;
    effects: CatalogEffect[];
    weapon: CatalogWeapon | null;
    conditionsText: string | null;
    recipe: CatalogRecipeLine[];
    set: CatalogSet | null;
};

/** A set of the user an item or a panoplie can be added to. */
export type MySet = {
    id: number;
    name: string;
    characterName: string;
    serverName: string;
};

/** The set targeted by the "add to set" mode of the catalogue. */
export type TargetSet = {
    id: number;
    name: string;
    characterName: string;
};

export type CompareItem = {
    id: number;
    name: string;
    level: number;
    type: string | null;
    slot: string | null;
    imageUrl: string;
    setName: string | null;
};

export type CompareValue = {
    formatted: string;
    value: number;
};

export type CompareRow = {
    stat: string;
    values: (CompareValue | null)[];
    bestIndexes: number[];
};

export type CompareWeaponRow = {
    label: string;
    values: (string | null)[];
};

/** An item kept in the comparison tray (the name is only used to label the tray). */
export type CompareSelectionItem = {
    id: number;
    name: string;
};

export type GameSetPiece = {
    id: number;
    name: string;
    level: number;
    type: string | null;
    slot: string | null;
    imageUrl: string;
};

export type GameSetDetail = {
    id: number;
    name: string;
    level: number;
    itemsCount: number;
    bonuses: CatalogSetBonus[];
    pieces: GameSetPiece[];
};
