import KamasText from '@/components/atoms/kamas-text';
import LedgerStat from '@/components/molecules/ledger-stat';
import { describeUnpriced } from '@/domain/purchases';
import type { PurchaseIndicators } from '@/domain/purchases';
import { cn } from '@/lib/utils';

const NO_BUDGET = 'Saisissez un budget pour calculer ce chiffre.';

export default function PurchaseIndicatorCards({
    indicators,
}: {
    indicators: PurchaseIndicators;
}) {
    const budgetLeft = indicators.budgetLeft;
    const overBudget = budgetLeft !== null && budgetLeft < 0;

    return (
        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <LedgerStat
                label="Coût estimé des achats prévus"
                hint={describeUnpriced(indicators.unpricedCount)}
            >
                <KamasText value={indicators.estimatedCost} />
            </LedgerStat>

            <LedgerStat
                label="Budget disponible"
                hint={indicators.budget === null ? NO_BUDGET : undefined}
            >
                <KamasText value={indicators.budget} />
            </LedgerStat>

            <LedgerStat
                label="Reste à financer"
                hint={
                    indicators.remainingToFund === null
                        ? NO_BUDGET
                        : 'Coût estimé − budget'
                }
            >
                <KamasText value={indicators.remainingToFund} />
            </LedgerStat>

            <LedgerStat
                theoretical
                label="Rentrées théoriques"
                hint="Prix de vente des items en vente (taxe déjà payée). Non réalisé."
            >
                <KamasText value={indicators.theoreticalInflow} />
            </LedgerStat>

            <LedgerStat
                theoretical
                label="Reste à financer après ventes"
                hint={
                    indicators.remainingToFundAfterSales === null
                        ? NO_BUDGET
                        : undefined
                }
            >
                <KamasText value={indicators.remainingToFundAfterSales} />
            </LedgerStat>

            <div
                role={overBudget ? 'alert' : undefined}
                className={cn(
                    'space-y-1 rounded-lg border p-3',
                    overBudget && 'border-red-500/60 bg-red-500/10',
                )}
            >
                <p className="text-xs text-muted-foreground">
                    Budget restant après achats
                </p>
                <p
                    className={cn(
                        'text-base tabular-nums',
                        overBudget &&
                            'font-semibold text-red-600 dark:text-red-400',
                    )}
                >
                    <KamasText value={budgetLeft} />
                </p>
                <p className="text-xs text-muted-foreground">
                    {budgetLeft === null
                        ? NO_BUDGET
                        : overBudget
                          ? 'Le budget est dépassé.'
                          : 'Budget − coût estimé'}
                </p>
            </div>
        </div>
    );
}
