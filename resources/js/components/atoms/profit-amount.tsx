import { describeProfit, profitTone } from '@/domain/trading';
import type { ProfitTone } from '@/domain/trading';
import { cn } from '@/lib/utils';

const TONE_CLASSES: Record<ProfitTone, string> = {
    gain: 'text-green-600 dark:text-green-400',
    loss: 'text-red-600 dark:text-red-400',
    neutral: 'text-muted-foreground',
};

/** A trading result: green when positive, red when negative. */
export default function ProfitAmount({
    net,
    className,
}: {
    net: number | null;
    className?: string;
}) {
    return (
        <span
            className={cn(
                'font-semibold tabular-nums',
                TONE_CLASSES[profitTone(net)],
                className,
            )}
        >
            {describeProfit(net)}
        </span>
    );
}
