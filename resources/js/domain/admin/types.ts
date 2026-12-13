export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    per_page: number;
    from: number | null;
    to: number | null;
};

export type Role = 'admin' | 'player';

export type AdminUser = {
    id: number;
    name: string;
    email: string;
    roles: string[];
    isSelf: boolean;
    charactersCount: number;
    createdAt: string;
    verified: boolean;
};

export type UserFilters = {
    q: string | null;
};

export type ReferenceType = 'classes' | 'servers' | 'slots';

export type NamedReference = {
    id: number;
    name: string;
    slug: string;
    charactersCount: number;
};

export type SlotGroup = 'equipment' | 'companion' | 'dofus';

export type SlotReference = {
    id: number;
    name: string;
    slug: string;
    group: SlotGroup;
    maxPerSet: number;
    sortOrder: number;
    itemsCount: number;
};

export type ReferencesData = {
    classes: NamedReference[];
    servers: NamedReference[];
    slots: SlotReference[];
};

/** Payload sent to the server to create or update a reference. Slots also use the slot fields. */
export type ReferenceDraft = {
    name: string;
    group?: SlotGroup;
    max_per_set?: number;
    sort_order?: number;
};

export type SyncStatus = 'running' | 'success' | 'failed' | 'skipped';

export type CatalogSyncRow = {
    id: number;
    status: SyncStatus;
    gameVersion: string | null;
    itemsCount: number;
    setsCount: number;
    apiCalls: number;
    error: string | null;
    startedAt: string;
    finishedAt: string | null;
};

export type CatalogStats = {
    items: number;
    resources: number;
    sets: number;
    effects: number;
    lastVersion: string | null;
    lastSuccessAt: string | null;
};

export type ApiLimits = {
    per_second: number;
    per_minute: number;
    per_hour: number;
    per_day: number;
    max_concurrent: number;
};

export type ApiUsage = {
    callsToday: number;
    callsLastHour: number;
    suspendedUntil: string | null;
    breakerOpenUntil: string | null;
    limits: ApiLimits;
};
