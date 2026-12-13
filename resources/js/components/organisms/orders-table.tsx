import { Link } from '@inertiajs/react';
import ItemImage from '@/components/atoms/item-image';
import ProfitAmount from '@/components/atoms/profit-amount';
import VerdictLight from '@/components/atoms/verdict-light';
import OrderActions from '@/components/organisms/order-actions';
import { Badge } from '@/components/ui/badge';
import { formatKamas } from '@/domain/sets';
import {
    describeListedFor,
    describeLots,
    isStaleOrder,
} from '@/domain/trading';
import type { MarketOrder } from '@/domain/trading';
import { history } from '@/routes/trading/items';

export default function OrdersTable({
    orders,
    taxRate,
    serverId,
    showActions = true,
}: {
    orders: MarketOrder[];
    taxRate: number;
    serverId: number | null;
    showActions?: boolean;
}) {
    if (orders.length === 0) {
        return (
            <p className="rounded-xl border border-dashed p-6 text-sm text-muted-foreground">
                Aucun ordre en vente pour le moment.
            </p>
        );
    }

    // The traffic light only exists on pages whose backend computes it (price history).
    const showVerdict = orders.some((order) => order.verdict !== undefined);

    return (
        <div className="overflow-x-auto rounded-lg border">
            <table className="w-full text-sm">
                <thead className="bg-muted/50 text-left text-xs text-muted-foreground">
                    <tr>
                        <th className="p-2">Objet</th>
                        <th className="p-2">Lots</th>
                        <th className="p-2 text-right">Prix du lot</th>
                        <th className="p-2 text-right">Taxe payée</th>
                        <th className="p-2 text-right">Net théorique</th>
                        {showVerdict && <th className="p-2">Rentabilité</th>}
                        <th className="p-2">Ancienneté</th>
                        {showActions && <th className="p-2" />}
                    </tr>
                </thead>
                <tbody>
                    {orders.map((order) => (
                        <tr key={order.id} className="border-t align-middle">
                            <td className="p-2">
                                <div className="flex items-center gap-2">
                                    {order.imageUrl && (
                                        <ItemImage
                                            src={order.imageUrl}
                                            alt=""
                                            className="size-8"
                                        />
                                    )}
                                    {serverId !== null ? (
                                        <Link
                                            className="font-medium underline-offset-4 hover:underline"
                                            href={
                                                history({
                                                    itemKey: order.itemKey,
                                                }).url + `?server=${serverId}`
                                            }
                                        >
                                            {order.itemName}
                                        </Link>
                                    ) : (
                                        <span className="font-medium">
                                            {order.itemName}
                                        </span>
                                    )}
                                </div>
                            </td>
                            <td className="p-2">
                                {describeLots(order.lots, order.lotSize)}
                            </td>
                            <td className="p-2 text-right tabular-nums">
                                {formatKamas(order.lotPrice)}
                            </td>
                            <td className="p-2 text-right tabular-nums">
                                {formatKamas(order.taxPaid)}
                            </td>
                            <td className="p-2 text-right italic">
                                <ProfitAmount net={order.theoreticalNet} />
                            </td>
                            {showVerdict && (
                                <td className="p-2">
                                    <VerdictLight verdict={order.verdict} />
                                </td>
                            )}
                            <td className="p-2">
                                <span className="text-muted-foreground">
                                    {describeListedFor(order.daysListed)}
                                </span>
                                {isStaleOrder(order.daysListed) && (
                                    <Badge
                                        variant="outline"
                                        className="ml-2 border-amber-500 text-amber-600 dark:text-amber-400"
                                    >
                                        À réajuster ?
                                    </Badge>
                                )}
                            </td>
                            {showActions && (
                                <td className="p-2">
                                    <OrderActions
                                        order={order}
                                        taxRate={taxRate}
                                    />
                                </td>
                            )}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
