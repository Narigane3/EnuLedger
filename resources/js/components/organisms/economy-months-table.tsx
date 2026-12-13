import MarginAmount from '@/components/atoms/margin-amount';
import { monthLabel } from '@/domain/purchases';
import { formatKamas } from '@/domain/sets';
import type { OverviewMonth } from '@/domain/economy';

export default function EconomyMonthsTable({
    months,
}: {
    months: OverviewMonth[];
}) {
    if (months.length === 0) {
        return null;
    }

    return (
        <div className="overflow-x-auto rounded-xl border">
            <table className="w-full min-w-[40rem] text-sm">
                <thead className="bg-muted/50 text-left text-xs text-muted-foreground">
                    <tr>
                        <th className="p-2">Mois</th>
                        <th className="p-2 text-right">Stuff dépensé</th>
                        <th className="p-2 text-right">Stuff revendu</th>
                        <th className="p-2 text-right">Négoce net</th>
                        <th className="p-2 text-right">Taxes négoce</th>
                        <th className="p-2 text-right">Production (info)</th>
                        <th className="p-2 text-right">Résultat</th>
                    </tr>
                </thead>
                <tbody>
                    {months.map((month) => (
                        <tr key={month.month} className="border-t">
                            <th scope="row" className="p-2 text-left">
                                {monthLabel(month.month)}
                            </th>
                            <td className="p-2 text-right tabular-nums">
                                {formatKamas(month.stuffSpent)}
                            </td>
                            <td className="p-2 text-right tabular-nums">
                                {formatKamas(month.stuffResold)}
                            </td>
                            <td className="p-2 text-right">
                                <MarginAmount value={month.tradingNet} />
                            </td>
                            <td className="p-2 text-right tabular-nums">
                                {formatKamas(month.tradingTaxes)}
                            </td>
                            <td className="p-2 text-right text-muted-foreground italic tabular-nums">
                                {formatKamas(month.productionCost)}
                            </td>
                            <td className="p-2 text-right">
                                <MarginAmount value={month.total} />
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
