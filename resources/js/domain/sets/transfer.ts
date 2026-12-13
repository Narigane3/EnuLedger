import type {
    ItemStatus,
    SetItem,
    TransferTarget,
    TransferTargetGroup,
} from './types';

/** Mirrors App\Actions\Sets\TransferSetItem: only an owned, unsold item can move. */
export const TRANSFERABLE_STATUSES: ItemStatus[] = [
    'bought',
    'equipped',
    'for_sale',
];

export function isTransferable(item: Pick<SetItem, 'status'>): boolean {
    return TRANSFERABLE_STATUSES.includes(item.status);
}

/** Groups targets by character, keeping the order received (sorted by character then set). */
export function groupTargetsByCharacter(
    targets: TransferTarget[],
): TransferTargetGroup[] {
    const groups = new Map<number, TransferTargetGroup>();

    for (const target of targets) {
        const group = groups.get(target.characterId) ?? {
            characterId: target.characterId,
            characterName: target.characterName,
            targets: [],
        };

        group.targets.push(target);
        groups.set(target.characterId, group);
    }

    return [...groups.values()];
}

export const TRANSFER_EXPLANATION =
    'L\u2019item garde son prix d\u2019achat et son historique. Il arrive dans l\u2019ensemble choisi avec le statut « Acheté » ; s\u2019il était en vente, la vente est retirée.';

export const NO_TRANSFER_TARGET_MESSAGE =
    'Aucun autre ensemble disponible. Créez un ensemble sur un autre personnage du même serveur (ou un second ensemble de ce personnage) pour pouvoir y transférer l\u2019item.';
