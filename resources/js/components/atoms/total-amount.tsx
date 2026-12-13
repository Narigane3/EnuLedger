import { describeTotal, totalTone } from '@/domain/economy';
import type { TotalTone } from '@/domain/economy';
import { cn } from '@/lib/utils';

const TONE_CLASSES: Record<TotalTone, string> = {
    gain: 'text-green-600 dark:text-green-400',
    spend: 'text-red-600 dark:text-red-400',
    neutral: 'text-muted-foreground',
};

/** Overall result: a positive total is a net gain, a negative one a net spend, spelled out. */
export default function TotalAmount({
    total,
    className,
}: {
    total: number;
    className?: string;
}) {
    return (
        <span
            className={cn(
                'font-semibold tabular-nums',
                TONE_CLASSES[totalTone(total)],
                className,
            )}
        >
            {describeTotal(total)}
        </span>
    );
}
