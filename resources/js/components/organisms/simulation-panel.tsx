import KamasText from '@/components/atoms/kamas-text';
import { Button } from '@/components/ui/button';
import { describeUnpriced } from '@/domain/purchases';
import type { Simulation } from '@/domain/purchases';
import { cn } from '@/lib/utils';

export default function SimulationPanel({
    simulation,
    onSelectAffordable,
    onClear,
}: {
    simulation: Simulation;
    onSelectAffordable: () => void;
    onClear: () => void;
}) {
    const over = simulation.budgetLeft !== null && simulation.budgetLeft < 0;

    return (
        <section
            aria-live="polite"
            className="sticky bottom-2 z-10 flex flex-wrap items-center gap-x-6 gap-y-2 rounded-xl border bg-background/95 p-3 shadow-md backdrop-blur"
        >
            <div>
                <p className="text-xs text-muted-foreground">Simulation</p>
                <p className="text-sm">
                    {simulation.count === 0
                        ? 'Cochez des lignes pour simuler un achat.'
                        : `${simulation.count} ligne${simulation.count > 1 ? 's' : ''} cochée${simulation.count > 1 ? 's' : ''}`}
                </p>
            </div>
            <div>
                <p className="text-xs text-muted-foreground">Coût cumulé</p>
                <p className="font-semibold tabular-nums">
                    <KamasText value={simulation.cost} />
                </p>
            </div>
            <div>
                <p className="text-xs text-muted-foreground">Budget restant</p>
                <p
                    className={cn(
                        'font-semibold tabular-nums',
                        over && 'text-red-600 dark:text-red-400',
                    )}
                    role={over ? 'alert' : undefined}
                >
                    <KamasText value={simulation.budgetLeft} />
                </p>
            </div>
            {describeUnpriced(simulation.unpricedCount) && (
                <p className="text-xs text-muted-foreground">
                    {describeUnpriced(simulation.unpricedCount)}
                </p>
            )}
            <div className="ml-auto flex gap-2">
                <Button
                    size="sm"
                    variant="secondary"
                    onClick={onSelectAffordable}
                >
                    Cocher les achats finançables
                </Button>
                <Button
                    size="sm"
                    variant="ghost"
                    onClick={onClear}
                    disabled={simulation.count === 0}
                >
                    Tout décocher
                </Button>
            </div>
        </section>
    );
}
