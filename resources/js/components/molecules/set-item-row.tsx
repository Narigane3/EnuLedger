import { Link } from '@inertiajs/react';
import { ArrowRightLeft, Hammer, History, Search, Trash2 } from 'lucide-react';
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
import { index as catalogIndex, show as catalogShow } from '@/routes/catalog';
import {
    catalogSearchQuery,
    isEmptyLine,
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
    const { save, remove } = useSetItemActions(item.id);

    return (
        <tr
            id={`item-${item.id}`}
            className="scroll-mt-20 border-t"
            data-test="set-item-row"
        >
            <td className="px-2 py-1.5">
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

                        {isEmptyLine(item) && (
                            <Button
                                variant="link"
                                size="sm"
                                className="h-auto p-0 text-xs"
                                asChild
                            >
                                <Link
                                    href={catalogIndex({
                                        query: catalogSearchQuery(
                                            setId,
                                            item.slot.slug,
                                        ),
                                    })}
                                    data-test="search-catalog"
                                >
                                    <Search /> Chercher dans le catalogue
                                </Link>
                            </Button>
                        )}
                    </div>
                </div>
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
