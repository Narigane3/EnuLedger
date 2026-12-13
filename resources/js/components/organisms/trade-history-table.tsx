import OrderStatusBadge from '@/components/atoms/order-status-badge';
import ProfitAmount from '@/components/atoms/profit-amount';
import VerdictLight from '@/components/atoms/verdict-light';
import { formatKamas } from '@/domain/sets';
import { describeLots, describeMargin, formatDate } from '@/domain/trading';
import type { ClosedOrder } from '@/domain/trading';

export default function TradeHistoryTable({
    orders,
}: {
    orders: ClosedOrder[];
}) {
    if (orders.length === 0) {
        return (
            <p className="rounded-xl border border-dashed p-6 text-sm text-muted-foreground">
                Aucune vente conclue ni ordre retiré pour le moment.
            </p>
        );
    }

    return (
        <div className="overflow-x-auto rounded-lg border">
            <table className="w-full text-sm">
                <thead className="bg-muted/50 text-left text-xs text-muted-foreground">
                    <tr>
                        <th className="p-2">Objet</th>
                        <th className="p-2">Statut</th>
                        <th className="p-2">Lots</th>
                        <th className="p-2 text-right">Prix du lot</th>
                        <th className="p-2 text-right">Taxes</th>
                        <th className="p-2 text-right">Marge nette</th>
                        <th className="p-2 text-right">Marge %</th>
                        <th className="p-2">Rentabilité</th>
                        <th className="p-2 text-right">Délai</th>
                        <th className="p-2 text-right">Date</th>
                    </tr>
                </thead>
                <tbody>
                    {orders.map((order) => (
                        <tr key={order.id} className="border-t">
                            <td className="p-2 font-medium">
                                {order.itemName}
                            </td>
                            <td className="p-2">
                                <OrderStatusBadge status={order.status} />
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
                            <td className="p-2 text-right">
                                <ProfitAmount net={order.net} />
                            </td>
                            <td className="p-2 text-right tabular-nums">
                                {describeMargin(order.marginPercent)}
                            </td>
                            <td className="p-2">
                                <VerdictLight verdict={order.verdict} />
                            </td>
                            <td className="p-2 text-right text-muted-foreground tabular-nums">
                                {order.daysToSell === null
                                    ? '—'
                                    : `${order.daysToSell} j`}
                            </td>
                            <td className="p-2 text-right text-muted-foreground tabular-nums">
                                {formatDate(order.resolvedAt)}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
