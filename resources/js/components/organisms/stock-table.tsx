import { Link } from '@inertiajs/react';
import ItemImage from '@/components/atoms/item-image';
import ListOrderDialog from '@/components/organisms/list-order-dialog';
import { Button } from '@/components/ui/button';
import { formatKamas } from '@/domain/sets';
import type { StockLine, TradingCharacter } from '@/domain/trading';
import { history } from '@/routes/trading/items';

export default function StockTable({
    stock,
    serverId,
    taxRate,
    characters,
}: {
    stock: StockLine[];
    serverId: number;
    taxRate: number;
    characters: TradingCharacter[];
}) {
    if (stock.length === 0) {
        return (
            <p className="rounded-xl border border-dashed p-6 text-sm text-muted-foreground">
                Le stock est vide. Enregistrez un achat pour suivre ses
                reventes.
            </p>
        );
    }

    return (
        <div className="overflow-x-auto rounded-lg border">
            <table className="w-full text-sm">
                <thead className="bg-muted/50 text-left text-xs text-muted-foreground">
                    <tr>
                        <th className="p-2">Objet</th>
                        <th className="p-2 text-right">Quantité</th>
                        <th className="p-2 text-right">
                            Prix de revient moyen
                        </th>
                        <th className="p-2 text-right">Valeur</th>
                        <th className="p-2 text-right">Dernier prix</th>
                        <th className="p-2" />
                    </tr>
                </thead>
                <tbody>
                    {stock.map((line) => (
                        <tr key={line.itemKey} className="border-t">
                            <td className="p-2">
                                <div className="flex items-center gap-2">
                                    {line.imageUrl && (
                                        <ItemImage
                                            src={line.imageUrl}
                                            alt=""
                                            className="size-8"
                                        />
                                    )}
                                    <span className="font-medium">
                                        {line.itemName}
                                    </span>
                                </div>
                            </td>
                            <td className="p-2 text-right tabular-nums">
                                {line.quantity.toLocaleString('fr-FR')}
                            </td>
                            <td className="p-2 text-right tabular-nums">
                                {formatKamas(line.avgCost)}
                            </td>
                            <td className="p-2 text-right tabular-nums">
                                {formatKamas(line.value)}
                            </td>
                            <td className="p-2 text-right tabular-nums">
                                {line.lastUnitPrice === null
                                    ? '—'
                                    : formatKamas(line.lastUnitPrice)}
                            </td>
                            <td className="p-2">
                                <div className="flex justify-end gap-2">
                                    <ListOrderDialog
                                        stock={line}
                                        serverId={serverId}
                                        taxRate={taxRate}
                                        characters={characters}
                                    />
                                    <Button
                                        size="sm"
                                        variant="secondary"
                                        asChild
                                    >
                                        <Link
                                            href={
                                                history({
                                                    itemKey: line.itemKey,
                                                }).url + `?server=${serverId}`
                                            }
                                        >
                                            Historique
                                        </Link>
                                    </Button>
                                </div>
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
