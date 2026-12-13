import { router } from '@inertiajs/react';
import { toast } from 'sonner';
import { restore as restoreCharacter } from '@/routes/trash/characters';
import { restore as restoreSet } from '@/routes/trash/sets';

export type TrashKind = 'character' | 'set';

/** Restores a soft-deleted character or set; the server explains refusals (name already used...). */
export function restoreTrashed(
    kind: TrashKind,
    id: number,
    onFinish: () => void,
): void {
    const url =
        kind === 'character' ? restoreCharacter.url(id) : restoreSet.url(id);

    router.post(
        url,
        {},
        {
            preserveScroll: true,
            onFinish,
            onError: (errors) =>
                toast.error(
                    Object.values(errors)[0] ?? 'Restauration impossible.',
                ),
        },
    );
}
