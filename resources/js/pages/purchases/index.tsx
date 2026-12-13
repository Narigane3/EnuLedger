import { Head } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import Heading from '@/components/heading';
import BreakdownBars from '@/components/organisms/breakdown-bars';
import PurchaseIndicatorCards from '@/components/organisms/purchase-indicators';
import PurchaseFiltersBar from '@/components/organisms/purchase-filters';
import PurchaseTable from '@/components/organisms/purchase-table';
import SaleWatchlist from '@/components/organisms/sale-watchlist';
import SimulationPanel from '@/components/organisms/simulation-panel';
import SpendingChart from '@/components/organisms/spending-chart';
import {
    selectAffordable,
    simulateSelection,
    toggleSelection,
    unaffordableCount,
} from '@/domain/purchases';
import type {
    PurchaseFilters,
    PurchaseOptions,
    PurchasePlan,
    PurchaseSortOption,
    Timeline,
    WatchlistItem,
} from '@/domain/purchases';
import { index } from '@/routes/purchases';

type Props = {
    filters: PurchaseFilters;
    plan: PurchasePlan;
    watchlist: WatchlistItem[];
    timeline: Timeline;
    options: PurchaseOptions;
    sorts: PurchaseSortOption[];
};

export default function PurchasesIndex({
    filters,
    plan,
    watchlist,
    timeline,
    options,
    sorts,
}: Props) {
    const [selected, setSelected] = useState<ReadonlySet<number>>(new Set());
    const hasBudget = plan.indicators.budget !== null;
    const simulation = useMemo(
        () => simulateSelection(plan.lines, selected, plan.indicators.budget),
        [plan, selected],
    );
    const blocked = hasBudget ? unaffordableCount(plan.lines) : 0;

    return (
        <>
            <Head title="Prochains achats" />

            <div className="space-y-8 p-4">
                <Heading
                    title="Prochains achats"
                    description="Ce qu'il reste à acheter, ce que cela coûte et ce que les ventes en cours peuvent financer."
                />

                <PurchaseFiltersBar
                    filters={filters}
                    options={options}
                    sorts={sorts}
                />

                <PurchaseIndicatorCards indicators={plan.indicators} />

                <section className="space-y-3">
                    <div className="flex flex-wrap items-baseline justify-between gap-2">
                        <h2 className="text-base font-semibold">
                            Ordre d&apos;achat suggéré
                        </h2>
                        {blocked > 0 && (
                            <p className="text-sm text-muted-foreground">
                                {blocked} achat{blocked > 1 ? 's' : ''} au-delà
                                du budget
                            </p>
                        )}
                    </div>
                    <PurchaseTable
                        lines={plan.lines}
                        hasBudget={hasBudget}
                        selected={selected}
                        onToggle={(id) =>
                            setSelected((current) =>
                                toggleSelection(current, id),
                            )
                        }
                    />
                    {plan.lines.length > 0 && (
                        <SimulationPanel
                            simulation={simulation}
                            onSelectAffordable={() =>
                                setSelected(selectAffordable(plan.lines))
                            }
                            onClear={() => setSelected(new Set())}
                        />
                    )}
                </section>

                <section className="space-y-3">
                    <h2 className="text-base font-semibold">
                        Ventes à surveiller
                    </h2>
                    <p className="text-sm text-muted-foreground">
                        Chiffres théoriques : une vente n&apos;est réalisée
                        qu&apos;au passage à « Vendu ».
                    </p>
                    <SaleWatchlist items={watchlist} />
                </section>

                <section className="space-y-4">
                    <h2 className="text-base font-semibold">
                        Évolution des dépenses
                    </h2>
                    <SpendingChart months={timeline.months} />
                    <div className="grid gap-6 md:grid-cols-2">
                        <BreakdownBars
                            title="Investi par emplacement"
                            entries={timeline.bySlot}
                        />
                        <BreakdownBars
                            title="Investi par personnage"
                            entries={timeline.byCharacter}
                        />
                    </div>
                </section>
            </div>
        </>
    );
}

PurchasesIndex.layout = {
    breadcrumbs: [{ title: 'Achats', href: index() }],
};
