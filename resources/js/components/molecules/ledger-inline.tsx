import KamasText from '@/components/atoms/kamas-text';
import NetAmount from '@/components/atoms/net-amount';
import type { Ledger } from '@/domain/ledger';

/** Compact one-line ledger: invested and net cost (and projected when something is for sale). */
export default function LedgerInline({ ledger }: { ledger: Ledger }) {
    return (
        <dl className="space-y-1 text-xs text-muted-foreground">
            <div className="flex justify-between gap-2">
                <dt>Investi</dt>
                <dd>
                    <KamasText value={ledger.invested} />
                </dd>
            </div>
            <div className="flex justify-between gap-2">
                <dt>Coût net</dt>
                <dd>
                    <NetAmount netCost={ledger.netCost} />
                </dd>
            </div>
            {ledger.forSaleCount > 0 && (
                <div className="flex justify-between gap-2 italic">
                    <dt>Projeté (théorique)</dt>
                    <dd>
                        <NetAmount netCost={ledger.projectedNetCost} />
                    </dd>
                </div>
            )}
        </dl>
    );
}
