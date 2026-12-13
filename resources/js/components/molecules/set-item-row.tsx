import { ArrowRightLeft, History, Trash2 } from 'lucide-react';
import KamasInput from '@/components/molecules/kamas-input';
import PrioritySelect from '@/components/molecules/priority-select';
import StatusSelect from '@/components/molecules/status-select';
import { describeNetResale, describeTax } from '@/domain/ledger';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    isTransferable,
    ITEM_NAME_MAX_LENGTH,
    useSetItemActions,
} from '@/domain/sets';
import type { SetItem } from '@/domain/sets';

export default function SetItemRow({
    item,
    onShowHistory,
    onTransfer,
}: {
    item: SetItem;
    onShowHistory: (item: SetItem) => void;
    onTransfer: (item: SetItem) => void;
}) {
    const { save, remove } = useSetItemActions(item.id);

    return (
        <tr className="border-t" data-test="set-item-row">
            <td className="px-2 py-1.5">
                <Input
                    key={item.name ?? ''}
                    defaultValue={item.name ?? ''}
                    maxLength={ITEM_NAME_MAX_LENGTH}
                    placeholder="Emplacement libre"
                    aria-label="Nom de l'équipement"
                    className="h-8 min-w-44"
                    onBlur={(event) => {
                        const next = event.target.value.trim();

                        if (next !== (item.name ?? '')) {
                            save('name', next === '' ? null : next);
                        }
                    }}
                    onKeyDown={(event) =>
                        event.key === 'Enter' && event.currentTarget.blur()
                    }
                />
            </td>
            <td className="px-2 py-1.5">
                <StatusSelect
                    value={item.status}
                    onChange={(status) => save('status', status)}
                />
            </td>
            <td className="px-2 py-1.5">
                <KamasInput
                    label="Prix estimé"
                    value={item.estimatedPrice}
                    onCommit={(value) => save('estimated_price', value)}
                />
            </td>
            <td className="px-2 py-1.5">
                <KamasInput
                    label="Prix d'achat"
                    value={item.purchasePrice}
                    onCommit={(value) => save('purchase_price', value)}
                />
            </td>
            <td className="px-2 py-1.5">
                <KamasInput
                    label="Prix de vente"
                    value={item.salePrice}
                    onCommit={(value) => save('sale_price', value)}
                />
                {(item.status === 'for_sale' || item.status === 'sold') &&
                    item.salePrice !== null && (
                        <p
                            className="mt-1 text-xs text-muted-foreground"
                            data-test="sale-breakdown"
                        >
                            {describeTax(item.taxPaid, item.taxRate)}
                            <br />
                            {describeNetResale(item.status, item.netResale)}
                        </p>
                    )}
            </td>
            <td className="px-2 py-1.5">
                <PrioritySelect
                    value={item.priority}
                    onChange={(priority) => save('priority', priority)}
                />
            </td>
            <td className="px-2 py-1.5 text-right whitespace-nowrap">
                <Button
                    variant="ghost"
                    size="icon"
                    aria-label="Historique"
                    onClick={() => onShowHistory(item)}
                >
                    <History />
                </Button>
                {isTransferable(item) && (
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label="Transférer"
                        data-test="transfer-item"
                        onClick={() => onTransfer(item)}
                    >
                        <ArrowRightLeft />
                    </Button>
                )}
                <Button
                    variant="ghost"
                    size="icon"
                    aria-label="Retirer la ligne"
                    onClick={remove}
                >
                    <Trash2 />
                </Button>
            </td>
        </tr>
    );
}
