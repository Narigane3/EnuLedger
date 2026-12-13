import { describeMarginAmount, marginTone } from '@/domain/profitability';
import { cn } from '@/lib/utils';

const TONE_CLASSES = {
    gain: 'text-green-600 dark:text-green-400',
    loss: 'text-red-600 dark:text-red-400',
    neutral: 'text-muted-foreground',
} as const;

/** A margin: green when positive, red when negative, always signed. */
export default function MarginAmount({
    value,
    className,
}: {
    value: number | null;
    className?: string;
}) {
    return (
        <span
            className={cn(
                'font-semibold tabular-nums',
                TONE_CLASSES[marginTone(value)],
                className,
            )}
        >
            {describeMarginAmount(value)}
        </span>
    );
}
