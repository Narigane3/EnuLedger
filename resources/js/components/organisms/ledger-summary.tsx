import KamasText from '@/components/atoms/kamas-text';
import NetAmount from '@/components/atoms/net-amount';
import LedgerStat from '@/components/molecules/ledger-stat';
import { LEDGER_LABELS } from '@/domain/ledger';
import type { Ledger } from '@/domain/ledger';

export default function LedgerSummary({ ledger }: { ledger: Ledger }) {
    return (
        <div
            className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3"
            data-test="ledger-summary"
        >
            <LedgerStat label={LEDGER_LABELS.invested}>
                <KamasText value={ledger.invested} />
            </LedgerStat>
            <LedgerStat
                label={LEDGER_LABELS.realizedResale}
                hint={`${ledger.soldCount} vendu(s), taxes déduites`}
            >
                <KamasText value={ledger.realizedResale} />
            </LedgerStat>
            <LedgerStat label={LEDGER_LABELS.taxesPaid}>
                <KamasText value={ledger.taxesPaid} />
            </LedgerStat>
            <LedgerStat label={LEDGER_LABELS.netCost} hint="Réalisé à ce jour">
                <NetAmount netCost={ledger.netCost} />
            </LedgerStat>
            <LedgerStat
                label={LEDGER_LABELS.theoreticalValue}
                hint={`${ledger.forSaleCount} en vente, pas encore vendu(s)`}
                theoretical
            >
                <KamasText value={ledger.theoreticalValue} />
            </LedgerStat>
            <LedgerStat
                label={LEDGER_LABELS.projectedNetCost}
                hint="Si tout se vend au prix affiché"
                theoretical
            >
                <NetAmount netCost={ledger.projectedNetCost} />
            </LedgerStat>
        </div>
    );
}
