import { verdictLabel, verdictTone } from '@/domain/profitability';
import type { Verdict, VerdictTone } from '@/domain/profitability';
import { cn } from '@/lib/utils';

const TONE_CLASSES: Record<VerdictTone, { pill: string; dot: string }> = {
    good: {
        pill: 'border-green-600/40 text-green-700 dark:text-green-400',
        dot: 'bg-green-600',
    },
    warn: {
        pill: 'border-amber-500/50 text-amber-700 dark:text-amber-400',
        dot: 'bg-amber-500',
    },
    bad: {
        pill: 'border-red-600/40 text-red-700 dark:text-red-400',
        dot: 'bg-red-600',
    },
    none: {
        pill: 'border-border text-muted-foreground',
        dot: 'bg-muted-foreground/50',
    },
};

/** Traffic light of a margin. The label is always written: the colour is never the only signal. */
export default function VerdictLight({
    verdict,
    className,
}: {
    verdict: Verdict | null | undefined;
    className?: string;
}) {
    const value = verdict ?? 'unknown';
    const tone = TONE_CLASSES[verdictTone(value)];

    return (
        <span
            className={cn(
                'inline-flex items-center gap-1.5 rounded-full border px-2 py-0.5 text-xs font-medium whitespace-nowrap',
                tone.pill,
                className,
            )}
            data-test="verdict-light"
            data-verdict={value}
        >
            <span
                aria-hidden="true"
                className={cn('size-2 rounded-full', tone.dot)}
            />
            {verdictLabel(value)}
        </span>
    );
}
