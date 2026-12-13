import { Link } from '@inertiajs/react';
import KamasText from '@/components/atoms/kamas-text';
import LedgerStat from '@/components/molecules/ledger-stat';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { describeMissing, expectedPriceSourceLabel } from '@/domain/production';
import type { PlanCost } from '@/domain/production';
import { index as tradingIndex } from '@/routes/trading';

/** Costs are computed by the backend. The expected sale price is shown for reference: margins come with lot L12. */
export default function PlanCostSummary({
    cost,
    serverId,
}: {
    cost: PlanCost;
    serverId: number;
}) {
    const expectedSource = expectedPriceSourceLabel(cost.expectedPriceSource);

    return (
        <section className="space-y-4" aria-label="Coût de production">
            {cost.incomplete && (
                <Alert variant="destructive" data-test="incomplete-banner">
                    <AlertTitle>Coût incomplet</AlertTitle>
                    <AlertDescription>
                        {describeMissing(cost.missingCount)} : le coût affiché
                        est un minimum, pas un coût réel. Saisissez un prix
                        manuel sur la ligne ou{' '}
                        <Link
                            href={tradingIndex({
                                query: { server: serverId },
                            })}
                            className="underline"
                        >
                            relevez un prix dans le négoce
                        </Link>
                        .
                    </AlertDescription>
                </Alert>
            )}

            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <LedgerStat label="Matériaux par unité">
                    <KamasText value={cost.materialsPerUnit} />
                </LedgerStat>
                <LedgerStat label="Annexes par unité">
                    <KamasText value={cost.annexPerUnit} />
                </LedgerStat>
                <LedgerStat label="Coût unitaire">
                    <strong>
                        <KamasText value={cost.unitCost} />
                    </strong>
                </LedgerStat>
                <LedgerStat label="Coût total">
                    <KamasText value={cost.totalCost} />
                </LedgerStat>
                <LedgerStat
                    label="Reste à acheter"
                    hint="Après déduction du stock"
                >
                    <KamasText value={cost.toBuyCost} />
                </LedgerStat>
            </div>

            {cost.expectedUnitPrice !== null && (
                <p className="text-sm text-muted-foreground">
                    Prix de vente attendu :{' '}
                    <KamasText value={cost.expectedUnitPrice} />
                    {expectedSource ? ` (${expectedSource})` : ''}
                </p>
            )}
        </section>
    );
}
