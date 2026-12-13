import type {
    CharacteristicSource,
    LevelMode,
    StatGroupKey,
    StatsView,
    ValueMode,
} from './types';

export const STAT_GROUP_ORDER: StatGroupKey[] = [
    'characteristics',
    'combat',
    'damage',
    'resistance',
];

export const STAT_GROUP_LABELS: Record<StatGroupKey, string> = {
    characteristics: 'Caractéristiques',
    combat: 'Combat',
    damage: 'Dommages',
    resistance: 'Résistances',
};

/** The six characteristics plus the action and movement point bases (the points typed by the user). */
export const BASE_POINT_STATS = [
    'Vitalité',
    'Sagesse',
    'Force',
    'Intelligence',
    'Chance',
    'Agilité',
    'PA',
    'PM',
] as const;

export const SOURCE_LABELS: Record<CharacteristicSource, string> = {
    base: 'Base',
    scroll: 'Parchemin',
    manual: 'Manuel',
};

export const VIEW_OPTIONS: { value: StatsView; label: string }[] = [
    { value: 'planned', label: 'Prévu' },
    { value: 'actual', label: 'Réel' },
];

export const VIEW_HINTS: Record<StatsView, string> = {
    planned: 'Tous les items sauf les vendus',
    actual: 'Seulement les items équipés',
};

export const VALUE_MODE_OPTIONS: { value: ValueMode; label: string }[] = [
    { value: 'min', label: 'Min' },
    { value: 'avg', label: 'Moyenne' },
    { value: 'max', label: 'Max' },
];

export const LEVEL_MODE_OPTIONS: { value: LevelMode; label: string }[] = [
    { value: 'computed', label: 'Calculé' },
    { value: 'manual', label: 'Saisi' },
];

export const LEVEL_MIN = 1;
export const LEVEL_MAX = 200;

/** How many points a "Chercher" shortcut asks for when no constraint says how many are missing. */
export const DEFAULT_SEARCH_GAIN = 10;

/** Maximum number of snapshots listed on the page and of stats shown per delta line. */
export const SNAPSHOT_DELTA_LIMIT = 4;

export const SET_COMPARE_MIN = 2;
export const SET_COMPARE_MAX = 4;
export const SET_COMPARE_STORAGE_KEY = 'enuledger.sets.compare';
