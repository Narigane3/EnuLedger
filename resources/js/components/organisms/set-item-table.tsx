import { useState } from 'react';
import AddLineButton from '@/components/molecules/add-line-button';
import EmptyDofusMessage from '@/components/molecules/empty-dofus-message';
import SetItemRow from '@/components/molecules/set-item-row';
import ItemHistoryDialog from '@/components/organisms/item-history-dialog';
import TransferItemDialog from '@/components/organisms/transfer-item-dialog';
import { groupBySlot, isEmptyLine, isRemovable } from '@/domain/sets';
import type { SetItem, SlotInfo, TransferTarget } from '@/domain/sets';
import type { ConstraintResult } from '@/domain/stats';

/** Slots whose lines are fixed: no "Ajouter" button. */
const NO_ADD_SLUGS = [
    'hat',
    'cloak',
    'amulet',
    'ring',
    'belt',
    'boots',
    'weapon',
    'shield',
];

const HEADERS = [
    'Équipement',
    'Statut',
    'Prix estimé',
    "Prix d'achat",
    'Prix de vente',
    'Priorité',
    '',
];

export default function SetItemTable({
    setId,
    items,
    slots,
    transferTargets,
    constraints = {},
}: {
    setId: number;
    items: SetItem[];
    slots: SlotInfo[];
    transferTargets: TransferTarget[];
    /** Unsatisfied conditions by line id (from the stats summary). */
    constraints?: Record<number, ConstraintResult[]>;
}) {
    const [historyItem, setHistoryItem] = useState<SetItem | null>(null);
    const [transferItem, setTransferItem] = useState<SetItem | null>(null);

    return (
        <>
            <div className="mb-24 rounded-xl border md:overflow-x-auto">
                <table className="block w-full text-sm md:table">
                    <thead className="hidden bg-muted/50 text-left text-xs text-muted-foreground md:table-header-group">
                        <tr>
                            {HEADERS.map((header, index) => (
                                <th
                                    key={index}
                                    className="px-2 py-2 font-medium"
                                >
                                    {header}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    {slots.map((info) => {
                        const lines =
                            groupBySlot(items).find(
                                (group) => group.slot.id === info.id,
                            )?.items ?? [];
                        const canAdd =
                            !isRemovable({ slot: info }) &&
                            !NO_ADD_SLUGS.includes(info.slug);
                        const isDofus = info.slug === 'dofus';
                        const filled = lines.filter(
                            (line) => !isEmptyLine(line),
                        ).length;

                        if (lines.length === 0 && !canAdd && !isDofus) {
                            return null;
                        }

                        return (
                            <tbody
                                key={info.id}
                                className="block md:table-row-group"
                            >
                                <tr className="flex items-center justify-between border-t bg-muted/30 md:table-row">
                                    <th
                                        colSpan={6}
                                        className="flex-1 px-2 py-1.5 text-left text-xs font-semibold md:table-cell"
                                    >
                                        {info.name}
                                        {(info.max > 1 || isDofus) && (
                                            <span className="ml-2 font-normal text-muted-foreground">
                                                {filled}/{info.max}
                                            </span>
                                        )}
                                    </th>
                                    <td className="px-2 py-1 text-right md:table-cell">
                                        {canAdd && (
                                            <AddLineButton
                                                setId={setId}
                                                slot={info}
                                            />
                                        )}
                                    </td>
                                </tr>
                                {lines.length === 0 && (
                                    <tr
                                        className="block border-t md:table-row"
                                        data-test="empty-slot"
                                    >
                                        <td
                                            colSpan={7}
                                            className="block px-2 py-3 text-sm text-muted-foreground md:table-cell"
                                        >
                                            {isDofus ? (
                                                <EmptyDofusMessage message="Ce n'est pas l'item que vous recherchez" />
                                            ) : (
                                                "Pas de pièce d'équipement ici"
                                            )}
                                        </td>
                                    </tr>
                                )}
                                {lines.map((item) => (
                                    <SetItemRow
                                        key={item.id}
                                        setId={setId}
                                        item={item}
                                        onShowHistory={setHistoryItem}
                                        onTransfer={setTransferItem}
                                        constraints={constraints[item.id]}
                                    />
                                ))}
                            </tbody>
                        );
                    })}
                </table>
            </div>

            <ItemHistoryDialog
                item={historyItem}
                onClose={() => setHistoryItem(null)}
            />

            <TransferItemDialog
                item={transferItem}
                targets={transferTargets}
                onClose={() => setTransferItem(null)}
            />
        </>
    );
}
