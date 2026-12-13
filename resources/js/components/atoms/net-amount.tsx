import { describeNet, netTone } from '@/domain/ledger';
import type { NetTone } from '@/domain/ledger';
import { cn } from '@/lib/utils';

const TONE_CLASSES: Record<NetTone, string> = {
    cost: 'text-red-600 dark:text-red-400',
    gain: 'text-green-600 dark:text-green-400',
    neutral: 'text-muted-foreground',
};

/** A net cost: red when it is a cost, green when it is a gain, with the wording spelled out. */
export default function NetAmount({
    netCost,
    className,
}: {
    netCost: number;
    className?: string;
}) {
    return (
        <span
            className={cn(
                'font-semibold tabular-nums',
                TONE_CLASSES[netTone(netCost)],
                className,
            )}
        >
            {describeNet(netCost)}
        </span>
    );
}
