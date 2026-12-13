export type StatsView = 'planned' | 'actual';
export type ValueMode = 'min' | 'avg' | 'max';
export type LevelMode = 'computed' | 'manual';
export type CharacteristicSource = 'base' | 'scroll' | 'manual';
export type StatGroupKey =
    | 'characteristics'
    | 'combat'
    | 'damage'
    | 'resistance';
export type ConstraintKind = 'level' | 'characteristic' | 'other';
export type ConstraintStatus = 'ok' | 'fail' | 'unknown';

export type StatTotal = {
    stat: string;
    group: StatGroupKey;
    base: number;
    scroll: number;
    manual: number;
    items: number;
    panoplies: number;
    total: number;
};

export type StatsLevel = {
    required: number;
    requiredBy: { itemId: number; name: string; level: number } | null;
    reference: number;
    mode: LevelMode;
    target: number | null;
    targetWarning: boolean;
};

export type PanoplieOwnedItem = { itemId: number; name: string };
export type PanoplieMissingPiece = {
    catalogItemId: number;
    name: string;
    level: number;
};
export type PanoplieEffect = { stat: string; value: number };
export type PanoplieGain = { stat: string; delta: number };

export type PanopliePanel = {
    gameSetId: number;
    name: string;
    owned: number;
    total: number;
    ownedItems: PanoplieOwnedItem[];
    missingPieces: PanoplieMissingPiece[];
    activeTier: number | null;
    activeEffects: PanoplieEffect[];
    nextTier: number | null;
    nextGain: PanoplieGain[];
};

export type ConstraintResult = {
    kind: ConstraintKind;
    status: ConstraintStatus;
    label: string;
    required: number | null;
    actual: number | null;
    missing: number | null;
    stat: string | null;
    raw: string | null;
};

export type ItemConstraints = {
    itemId: number;
    name: string;
    results: ConstraintResult[];
};

/** SetStats::toArray(). */
export type SetStatsData = {
    view: StatsView;
    valueMode: ValueMode;
    unlinkedCount: number;
    totals: StatTotal[];
    level: StatsLevel;
    panoplies: PanopliePanel[];
    constraints: ItemConstraints[];
    failing: number;
};

export type StatsSetSettings = {
    id: number;
    characterId: number;
    name: string;
    notes: string | null;
    targetLevel: number | null;
    levelMode: LevelMode;
    manualLevel: number | null;
    statsView: StatsView;
    valueMode: ValueMode;
};

export type CharacteristicRow = {
    stat: string;
    source: CharacteristicSource;
    value: number;
};

export type StatSnapshot = {
    id: number;
    takenAt: string;
    requiredLevel: number;
    failing: number;
    stats: Record<string, number>;
};

export type StatOptions = {
    groups: Record<StatGroupKey, string[]>;
};

/** Sent with the set page: only the constraints that are not satisfied. */
export type StatsSummary = {
    requiredLevel: number;
    referenceLevel: number;
    failing: number;
    constraints: { itemId: number; results: ConstraintResult[] }[];
};

export type StatGroup = {
    key: StatGroupKey;
    label: string;
    totals: StatTotal[];
};

/** A characteristic row being edited in the form. */
export type CharacteristicDraft = {
    key: string;
    stat: string;
    source: CharacteristicSource;
    value: string;
};

export type SnapshotDelta = { stat: string; delta: number };

export type CompareSetPanoplie = {
    name: string;
    owned: number;
    total: number;
    activeTier: number | null;
};

export type CompareSetSummary = {
    id: number;
    name: string;
    characterName: string;
    serverName: string;
    requiredLevel: number;
    referenceLevel: number;
    failing: number;
    netCost: number;
    panoplies: CompareSetPanoplie[];
};

export type CompareSetRow = {
    stat: string;
    group: StatGroupKey;
    values: number[];
    bestIndexes: number[];
};

export type CompareSetSelectionItem = {
    id: number;
    name: string;
};
