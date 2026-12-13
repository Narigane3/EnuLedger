import { SLOT_GROUP_OPTIONS } from './rules';
import type {
    ApiLimits,
    ApiUsage,
    CatalogSyncRow,
    NamedReference,
    ReferenceType,
    SlotGroup,
    SlotReference,
} from './types';

/** "2026-12-13T05:00:12+01:00" -> "13/12/2026 05:00". */
export function formatDateTime(iso: string | null | undefined): string {
    if (!iso) {
        return '—';
    }

    const date = new Date(iso);

    if (Number.isNaN(date.getTime())) {
        return '—';
    }

    return date.toLocaleString('fr-FR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

export function slotGroupLabel(group: SlotGroup): string {
    return SLOT_GROUP_OPTIONS.find((o) => o.value === group)?.label ?? group;
}

export type SyncTone = 'neutral' | 'good' | 'bad' | 'warning';

export function syncTone(status: CatalogSyncRow['status']): SyncTone {
    switch (status) {
        case 'success':
            return 'good';
        case 'failed':
            return 'bad';
        case 'running':
            return 'warning';
        default:
            return 'neutral';
    }
}

/** Duration of a sync, e.g. "2 s", or "—" while it is still running. */
export function syncDuration(row: CatalogSyncRow): string {
    if (!row.finishedAt) {
        return '—';
    }

    const seconds = Math.max(
        0,
        Math.round(
            (new Date(row.finishedAt).getTime() -
                new Date(row.startedAt).getTime()) /
                1000,
        ),
    );

    return seconds >= 60
        ? `${Math.floor(seconds / 60)} min ${seconds % 60} s`
        : `${seconds} s`;
}

export type UsageMeter = {
    label: string;
    used: number | null;
    limit: number;
    percent: number;
    tone: SyncTone;
};

/** Usage versus the configured limits. Only the windows the server reports a usage for are shown. */
export function usageMeters(api: ApiUsage): UsageMeter[] {
    const meter = (
        label: string,
        used: number | null,
        limit: number,
    ): UsageMeter => {
        const percent =
            used === null || limit <= 0
                ? 0
                : Math.min(100, Math.round((used / limit) * 100));

        return {
            label,
            used,
            limit,
            percent,
            tone: percent >= 90 ? 'bad' : percent >= 70 ? 'warning' : 'good',
        };
    };
    const limits: ApiLimits = api.limits;

    return [
        meter('Appels aujourd’hui', api.callsToday, limits.per_day),
        meter(
            'Appels sur la dernière heure',
            api.callsLastHour,
            limits.per_hour,
        ),
    ];
}

/** Active protection that stops every API call right now (suspension after a 429, or open circuit breaker). */
export function apiBlockedUntil(
    api: ApiUsage,
    now = new Date(),
): string | null {
    const candidates = [api.suspendedUntil, api.breakerOpenUntil].filter(
        (value): value is string => !!value && new Date(value) > now,
    );

    if (candidates.length === 0) {
        return null;
    }

    return candidates.sort().at(-1) ?? null;
}

export function referenceUsageLabel(
    type: ReferenceType,
    row: NamedReference | SlotReference,
): string {
    if (type === 'slots') {
        const count = (row as SlotReference).itemsCount;

        return `${count} ligne${count > 1 ? 's' : ''}`;
    }

    const count = (row as NamedReference).charactersCount;

    return `${count} personnage${count > 1 ? 's' : ''}`;
}

/** A reference used by characters or set lines cannot be deleted (the server refuses it). */
export function isReferenceInUse(
    type: ReferenceType,
    row: NamedReference | SlotReference,
): boolean {
    return type === 'slots'
        ? (row as SlotReference).itemsCount > 0
        : (row as NamedReference).charactersCount > 0;
}
