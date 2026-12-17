import { Link } from '@inertiajs/react';
import { ArrowRightLeft, Eraser, Hammer, History, Trash2 } from 'lucide-react';
import ConstraintBadge from '@/components/atoms/constraint-badge';
import ItemImage from '@/components/atoms/item-image';
import LevelBadge from '@/components/atoms/level-badge';
import KamasInput from '@/components/molecules/kamas-input';
import PrioritySelect from '@/components/molecules/priority-select';
import SlotItemSearch from '@/components/molecules/slot-item-search';
import StatusSelect from '@/components/molecules/status-select';
import { describeNetResale, describeTax } from '@/domain/ledger';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { compare as productionCompare } from '@/routes/production';
import { show as catalogShow } from '@/routes/catalog';
import {
    isEmptyLine,
    isRemovable,
    isTransferable,
    ITEM_NAME_MAX_LENGTH,
    useSetItemActions,
} from '@/domain/sets';
import type { SetItem } from '@/domain/sets';
import type { ConstraintResult } from '@/domain/stats';

export default function SetItemRow({
    setId,
    item,
    onShowHistory,
    onTransfer,
    constraints = [],
}: {
    setId: number;
    item: SetItem;
    onShowHistory: (item: SetItem) => void;
    onTransfer: (item: SetItem) => void;
    /** Conditions of this line that are not satisfied or could not be evaluated. */
    constraints?: ConstraintResult[];
}) {
    const { save, remove, clear } = useSetItemActions(item.id);

    return (
        <tr
            id={`item-${item.id}`}
            className="block scroll-mt-20 border-t md:table-row"
            data-test="set-item-row"
        >
            <td className="block px-2 py-1.5 before:mb-1 before:block before:text-xs before:text-muted-foreground before:content-['Équipement'] md:table-cell md:before:hidden">
                <div className="flex items-center gap-2">
                    {item.catalogItemId !== null && item.imageUrl && (
                        <Link
                            href={catalogShow(item.catalogItemId)}
                            aria-label={`Voir ${item.name ?? 'l’item'} dans le catalogue`}
                            title="Voir dans le catalogue"
                            data-test="catalog-link"
                        >
                            <ItemImage
                                src={item.imageUrl}
                                alt={item.name ?? ''}
                                className="size-8"
                            />
                        </Link>
                    )}
                    <div className="min-w-0 flex-1">
                        {isEmptyLine(item) ? (
                            <SlotItemSearch
                                setId={setId}
                                lineId={item.id}
                                slotSlug={item.slot.slug}
                                onFreeName={(name) => save('name', name)}
                            />
                        ) : (
                            <div className="flex items-center gap-2">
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
                                            save(
                                                'name',
                                                next === '' ? null : next,
                                            );
                                        }
                                    }}
                                    onKeyDown={(event) =>
                                        event.key === 'Enter' &&
                                        event.currentTarget.blur()
                                    }
                                />
                                {item.catalogLevel !== null && (
                                    <LevelBadge level={item.catalogLevel} />
                                )}
                            </div>
                        )}

                        {constraints.length > 0 && (
                            <div className="mt-1">
                                <ConstraintBadge results={constraints} />
                            </div>
                        )}
                    </div>
                </div>
            </td>
            <td className="block px-2 py-1.5 before:mb-1 before:block before:text-xs before:text-muted-foreground before:content-['Statut'] md:table-cell md:before:hidden">
                <StatusSelect
                    value={item.status}
                    onChange={(status) => save('status', status)}
                />
            </td>
            <td className="block px-2 py-1.5 before:mb-1 before:block before:text-xs before:text-muted-foreground before:content-['Prix_estimé'] md:table-cell md:before:hidden">
                <KamasInput
                    label="Prix estimé"
                    value={item.estimatedPrice}
                    onCommit={(value) => save('estimated_price', value)}
                />
            </td>
            <td className="block px-2 py-1.5 before:mb-1 before:block before:text-xs before:text-muted-foreground before:content-['Prix_d’achat'] md:table-cell md:before:hidden">
                <KamasInput
                    label="Prix d'achat"
                    value={item.purchasePrice}
                    onCommit={(value) => save('purchase_price', value)}
                />
            </td>
            <td className="block px-2 py-1.5 before:mb-1 before:block before:text-xs before:text-muted-foreground before:content-['Prix_de_vente'] md:table-cell md:before:hidden">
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
            <td className="block px-2 py-1.5 before:mb-1 before:block before:text-xs before:text-muted-foreground before:content-['Priorité'] md:table-cell md:before:hidden">
                <PrioritySelect
                    value={item.priority}
                    onChange={(priority) => save('priority', priority)}
                />
            </td>
            <td className="block px-2 py-1.5 text-right md:table-cell md:whitespace-nowrap">
                <Button
                    variant="ghost"
                    size="icon"
                    aria-label="Historique"
                    onClick={() => onShowHistory(item)}
                >
                    <History />
                </Button>
                {item.catalogItemId !== null && (
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label="Fabriquer ?"
                        title="Fabriquer ou acheter ?"
                        data-test="craft-or-buy"
                        asChild
                    >
                        <Link href={productionCompare(item.catalogItemId)}>
                            <Hammer />
                        </Link>
                    </Button>
                )}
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
                {!isEmptyLine(item) && (
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label="Retirer l'équipement"
                        title="Retirer l'équipement de la ligne"
                        data-test="clear-item"
                        onClick={clear}
                    >
                        <Eraser />
                    </Button>
                )}
                {isRemovable(item) && (
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label="Retirer la ligne"
                        onClick={remove}
                    >
                        <Trash2 />
                    </Button>
                )}
            </td>
        </tr>
    );
}
