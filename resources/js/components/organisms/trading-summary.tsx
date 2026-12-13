import ProfitAmount from '@/components/atoms/profit-amount';
import LedgerStat from '@/components/molecules/ledger-stat';
import { formatKamas } from '@/domain/sets';
import type { TradingSummary } from '@/domain/trading';

/** Realized figures first, then what is only theoretical (stock and orders still on sale). */
export default function TradingSummaryCards({
    summary,
}: {
    summary: TradingSummary;
}) {
    return (
        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <LedgerStat
                label="Net réalisé"
                hint="Ventes conclues, taxes déduites"
            >
                <ProfitAmount net={summary.realizedNet} />
            </LedgerStat>
            <LedgerStat label="Taxes HDV payées">
                <span className="font-semibold tabular-nums">
                    {formatKamas(summary.taxesPaid)}
                </span>
            </LedgerStat>
            <LedgerStat label="Ventes conclues">
                <span className="font-semibold tabular-nums">
                    {summary.soldCount.toLocaleString('fr-FR')}
                </span>
            </LedgerStat>
            <LedgerStat
                label="Valeur du stock"
                hint="Au prix de revient"
                theoretical
            >
                <span className="font-semibold tabular-nums">
                    {formatKamas(summary.stockValue)}
                </span>
            </LedgerStat>
            <LedgerStat
                label="Net théorique en vente"
                hint="Si tous les ordres se vendent"
                theoretical
            >
                <ProfitAmount net={summary.theoreticalNet} />
            </LedgerStat>
        </div>
    );
}
