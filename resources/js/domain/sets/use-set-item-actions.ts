import { router } from '@inertiajs/react';
import { toast } from 'sonner';
import { clear, destroy, transfer, update } from '@/routes/items';
import { store } from '@/routes/sets/items';
import type { SetItemField } from './types';

function firstError(errors: Record<string, string>): string {
    return Object.values(errors)[0] ?? 'Enregistrement impossible.';
}

/** Inline-edit endpoints of a set item. Sends one field at a time and reports server rule errors. */
export function useSetItemActions(itemId: number) {
    return {
        save: (field: SetItemField, value: string | number | null) => {
            router.patch(
                update.url(itemId),
                { [field]: value },
                {
                    preserveScroll: true,
                    preserveState: true,
                    onError: (errors) => toast.error(firstError(errors)),
                },
            );
        },
        clear: () => {
            router.post(clear.url(itemId), {}, { preserveScroll: true });
        },
        remove: () => {
            router.delete(destroy.url(itemId), { preserveScroll: true });
        },
    };
}

export function addLine(setId: number, slotId: number): void {
    router.post(
        store.url(setId),
        { slot_id: slotId },
        {
            preserveScroll: true,
            onError: (errors) => toast.error(firstError(errors)),
        },
    );
}

/** Moves an item to another set (same user and server). Reports the server rule errors. */
export function transferItem(
    itemId: number,
    targetSetId: number,
    onSuccess: () => void,
): void {
    router.post(
        transfer.url(itemId),
        { target_set_id: targetSetId },
        {
            preserveScroll: true,
            onSuccess,
            onError: (errors) => toast.error(firstError(errors)),
        },
    );
}
