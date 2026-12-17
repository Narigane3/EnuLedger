import { useState } from 'react';
import AddLineButton from '@/components/molecules/add-line-button';
import SetItemRow from '@/components/molecules/set-item-row';
import ItemHistoryDialog from '@/components/organisms/item-history-dialog';
import TransferItemDialog from '@/components/organisms/transfer-item-dialog';
import { groupBySlot, isEmptyLine, isRemovable } from '@/domain/sets';
import type { SetItem, SlotInfo, TransferTarget } from '@/domain/sets';
import type { ConstraintResult } from '@/domain/stats';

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
            <div className="mb-24 overflow-x-auto rounded-xl border">
                <table className="w-full text-sm">
                    <thead className="bg-muted/50 text-left text-xs text-muted-foreground">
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
                        const canAdd = !isRemovable({ slot: info });
                        const filled = lines.filter(
                            (line) => !isEmptyLine(line),
                        ).length;

                        if (lines.length === 0 && !canAdd) {
                            return null;
                        }

                        return (
                            <tbody key={info.id}>
                                <tr className="border-t bg-muted/30">
                                    <th
                                        colSpan={6}
                                        className="px-2 py-1.5 text-left text-xs font-semibold"
                                    >
                                        {info.name}
                                        {info.max > 1 && (
                                            <span className="ml-2 font-normal text-muted-foreground">
                                                {filled}/{info.max}
                                            </span>
                                        )}
                                    </th>
                                    <td className="px-2 py-1 text-right">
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
                                        className="border-t"
                                        data-test="empty-slot"
                                    >
                                        <td
                                            colSpan={7}
                                            className="px-2 py-3 text-sm text-muted-foreground"
                                        >
                                            Pas de pièce d'équipement ici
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
