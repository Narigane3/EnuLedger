import MarginAmount from '@/components/atoms/margin-amount';
import NetAmount from '@/components/atoms/net-amount';
import TotalAmount from '@/components/atoms/total-amount';
import LedgerStat from '@/components/molecules/ledger-stat';
import { formatKamas } from '@/domain/sets';
import type { OverviewTotals } from '@/domain/economy';

/**
 * Stuff cost, trading result, production cost (information only) and the overall result of the period.
 */
export default function EconomyTotals({ totals }: { totals: OverviewTotals }) {
    return (
        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <LedgerStat
                label="Stuff : coût net"
                hint="Achats moins reventes réalisées, taxes comprises"
            >
                <NetAmount netCost={totals.stuffNet} />
            </LedgerStat>
            <LedgerStat
                label="Négoce : résultat net"
                hint="Ventes conclues, taxes et coûts déduits"
            >
                <MarginAmount value={totals.tradingNet} />
            </LedgerStat>
            <LedgerStat
                label="Production : coût engagé"
                hint="Information seulement : déjà compté dans le négoce quand le produit se vend"
                theoretical
            >
                <span className="tabular-nums">
                    {formatKamas(totals.productionCost)}
                </span>
            </LedgerStat>
            <LedgerStat
                label="Résultat global"
                hint="Négoce − stuff. Positif : gain net, négatif : dépense nette"
            >
                <TotalAmount total={totals.total} />
            </LedgerStat>
        </div>
    );
}
