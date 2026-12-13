import { AlertTriangle, HelpCircle } from 'lucide-react';
import { describeLineConstraints, failingResults } from '@/domain/stats';
import type { ConstraintResult } from '@/domain/stats';
import { cn } from '@/lib/utils';

/** Red badge when a condition is not satisfied, grey when it could not be evaluated. */
export default function ConstraintBadge({
    results,
}: {
    results: ConstraintResult[];
}) {
    const failing = failingResults(results);
    const isFail = failing.length > 0;
    const count = isFail ? failing.length : results.length;
    const Icon = isFail ? AlertTriangle : HelpCircle;

    return (
        <span
            title={describeLineConstraints(results)}
            data-test={isFail ? 'constraint-fail' : 'constraint-unknown'}
            className={cn(
                'inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium',
                isFail
                    ? 'bg-red-100 text-red-700 dark:bg-red-950 dark:text-red-300'
                    : 'bg-muted text-muted-foreground',
            )}
        >
            <Icon className="size-3" />
            {isFail
                ? `${count} contrainte${count > 1 ? 's' : ''}`
                : 'À vérifier'}
        </span>
    );
}
