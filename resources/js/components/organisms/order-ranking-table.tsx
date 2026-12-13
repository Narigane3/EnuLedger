import { Link } from '@inertiajs/react';
import ItemImage from '@/components/atoms/item-image';
import ProfitAmount from '@/components/atoms/profit-amount';
import VerdictLight from '@/components/atoms/verdict-light';
import { ITEM_PLACEHOLDER_URL } from '@/domain/catalog';
import { describeAvgDays } from '@/domain/economy';
import type { RankedOrder } from '@/domain/economy';
import { describeMargin } from '@/domain/trading';
import { history } from '@/routes/trading/items';

export default function OrderRankingTable({
    orders,
    serverId,
}: {
    orders: RankedOrder[];
    serverId: number | null;
}) {
    if (orders.length === 0) {
        return (
            <p className="rounded-xl border border-dashed p-6 text-sm text-muted-foreground">
                Aucune vente conclue sur cette période et ce serveur.
            </p>
        );
    }

    return (
        <div className="overflow-x-auto rounded-xl border">
            <table className="w-full min-w-[44rem] text-sm">
                <thead className="bg-muted/50 text-left text-xs text-muted-foreground">
                    <tr>
                        <th className="p-2">#</th>
                        <th className="p-2">Objet</th>
                        <th className="p-2 text-right">Ordres</th>
                        <th className="p-2 text-right">Unités</th>
                        <th className="p-2 text-right">Net</th>
                        <th className="p-2 text-right">Marge %</th>
                        <th className="p-2 text-right">Délai moyen</th>
                        <th className="p-2">Rentabilité</th>
                    </tr>
                </thead>
                <tbody>
                    {orders.map((order, index) => (
                        <tr
                            key={order.itemKey}
                            className="border-t align-middle"
                            data-test="ranked-order"
                        >
                            <td className="p-2 text-muted-foreground tabular-nums">
                                {index + 1}
                            </td>
                            <td className="p-2">
                                <div className="flex items-center gap-2">
                                    <ItemImage
                                        src={
                                            order.imageUrl ??
                                            ITEM_PLACEHOLDER_URL
                                        }
                                        alt=""
                                        className="size-8"
                                    />
                                    <Link
                                        className="font-medium underline-offset-4 hover:underline"
                                        href={
                                            history({ itemKey: order.itemKey })
                                                .url +
                                            (serverId === null
                                                ? ''
                                                : `?server=${serverId}`)
                                        }
                                    >
                                        {order.itemName}
                                    </Link>
                                </div>
                            </td>
                            <td className="p-2 text-right tabular-nums">
                                {order.ordersCount.toLocaleString('fr-FR')}
                            </td>
                            <td className="p-2 text-right tabular-nums">
                                {order.units.toLocaleString('fr-FR')}
                            </td>
                            <td className="p-2 text-right">
                                <ProfitAmount net={order.net} />
                            </td>
                            <td className="p-2 text-right tabular-nums">
                                {describeMargin(order.marginPercent)}
                            </td>
                            <td className="p-2 text-right text-muted-foreground tabular-nums">
                                {describeAvgDays(order.avgDaysToSell)}
                            </td>
                            <td className="p-2">
                                <VerdictLight verdict={order.verdict} />
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
