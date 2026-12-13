import { router } from '@inertiajs/react';
import { toast } from 'sonner';
import { sync } from '@/routes/admin/catalog';
import { destroy, store, update } from '@/routes/admin/referentials';
import { destroy as destroyUser } from '@/routes/admin/users';
import { update as updateRole } from '@/routes/admin/users/role';
import type { ReferenceDraft, ReferenceType, Role } from './types';

function firstError(errors: Record<string, string>, fallback: string): string {
    return Object.values(errors)[0] ?? fallback;
}

export function changeUserRole(userId: number, role: Role): void {
    router.patch(
        updateRole.url(userId),
        { role },
        {
            preserveScroll: true,
            onError: (errors) =>
                toast.error(
                    firstError(errors, 'Changement de rôle impossible.'),
                ),
        },
    );
}

export function deleteUser(userId: number, onDone: () => void): void {
    router.delete(destroyUser.url(userId), {
        preserveScroll: true,
        onSuccess: onDone,
        onError: (errors) =>
            toast.error(firstError(errors, 'Suppression impossible.')),
    });
}

export function createReference(
    type: ReferenceType,
    draft: ReferenceDraft,
    onSuccess: () => void,
    onErrors: (errors: Record<string, string>) => void,
): void {
    router.post(store.url(type), draft, {
        preserveScroll: true,
        onSuccess,
        onError: onErrors,
    });
}

export function updateReference(
    type: ReferenceType,
    id: number,
    draft: ReferenceDraft,
    onSuccess: () => void,
    onErrors: (errors: Record<string, string>) => void,
): void {
    router.patch(update.url({ type, id }), draft, {
        preserveScroll: true,
        onSuccess,
        onError: onErrors,
    });
}

export function deleteReference(
    type: ReferenceType,
    id: number,
    onDone: () => void,
): void {
    router.delete(destroy.url({ type, id }), {
        preserveScroll: true,
        onSuccess: onDone,
        onError: (errors) =>
            toast.error(firstError(errors, 'Suppression impossible.')),
    });
}

/** Starts the catalogue synchronisation in the background (queued on the server). */
export function startCatalogSync(force: boolean, onFinish: () => void): void {
    router.post(sync.url(), force ? { force: 1 } : {}, {
        preserveScroll: true,
        onFinish,
        onError: (errors) =>
            toast.error(firstError(errors, 'Synchronisation impossible.')),
    });
}
