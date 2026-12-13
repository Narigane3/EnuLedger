import type { ReferenceType, Role, SlotGroup, SyncStatus } from './types';

/** Mirrors the server-side validation of the admin forms. */
export const REFERENCE_NAME_MAX_LENGTH = 60;
export const SLOT_MAX_PER_SET = 12;
export const USER_SEARCH_DEBOUNCE_MS = 300;

export const ROLE_OPTIONS: { value: Role; label: string }[] = [
    { value: 'player', label: 'Joueur' },
    { value: 'admin', label: 'Administrateur' },
];

export const REFERENCE_TABS: { value: ReferenceType; label: string }[] = [
    { value: 'classes', label: 'Classes' },
    { value: 'servers', label: 'Serveurs' },
    { value: 'slots', label: 'Emplacements' },
];

export const SLOT_GROUP_OPTIONS: { value: SlotGroup; label: string }[] = [
    { value: 'equipment', label: 'Équipement' },
    { value: 'companion', label: 'Compagnon' },
    { value: 'dofus', label: 'Dofus' },
];

export const SYNC_STATUS_LABELS: Record<SyncStatus, string> = {
    running: 'En cours',
    success: 'Réussie',
    failed: 'Échec',
    skipped: 'Ignorée (déjà à jour)',
};
