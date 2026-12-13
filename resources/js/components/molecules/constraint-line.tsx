import { Link } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, HelpCircle, Search } from 'lucide-react';
import { index as catalogIndex } from '@/routes/catalog';
import {
    describeConstraint,
    missingStatQuery,
    searchGain,
} from '@/domain/stats';
import type { ConstraintResult } from '@/domain/stats';
import { cn } from '@/lib/utils';

const STYLES = {
    fail: 'text-red-600 dark:text-red-400',
    unknown: 'text-muted-foreground',
    ok: 'text-green-600 dark:text-green-400',
} as const;

const ICONS = {
    fail: AlertTriangle,
    unknown: HelpCircle,
    ok: CheckCircle2,
} as const;

/** One evaluated condition. With a set and a level, a missing characteristic links to a catalogue search to fill the gap. */
export default function ConstraintLine({
    result,
    setId,
    referenceLevel,
}: {
    result: ConstraintResult;
    setId?: number;
    referenceLevel?: number;
}) {
    const Icon = ICONS[result.status];
    const canSearch =
        result.status === 'fail' &&
        result.kind === 'characteristic' &&
        result.stat !== null &&
        setId !== undefined &&
        referenceLevel !== undefined;

    return (
        <li
            className={cn(
                'flex items-start gap-2 text-sm',
                STYLES[result.status],
            )}
            data-test={`constraint-${result.status}`}
        >
            <Icon className="mt-0.5 size-4 shrink-0" />
            <span className="flex-1">{describeConstraint(result)}</span>
            {canSearch && result.stat !== null && (
                <Link
                    href={catalogIndex({
                        query: missingStatQuery(
                            result.stat,
                            searchGain(result.missing ?? 0),
                            setId,
                            referenceLevel,
                        ),
                    })}
                    className="inline-flex items-center gap-1 text-xs underline"
                >
                    <Search className="size-3" /> Chercher
                </Link>
            )}
        </li>
    );
}
