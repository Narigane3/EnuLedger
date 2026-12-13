import type { UsageMeter as Meter } from '@/domain/admin';
import { cn } from '@/lib/utils';

const BAR_CLASSES = {
    good: 'bg-green-500',
    warning: 'bg-amber-500',
    bad: 'bg-red-500',
    neutral: 'bg-muted-foreground',
} as const;

/** Usage of one API limit window as an accessible bar. */
export default function UsageMeter({ meter }: { meter: Meter }) {
    return (
        <div className="space-y-1">
            <div className="flex items-baseline justify-between text-sm">
                <span>{meter.label}</span>
                <span className="text-muted-foreground">
                    {meter.used ?? '—'} / {meter.limit}
                </span>
            </div>
            <div
                role="progressbar"
                aria-label={meter.label}
                aria-valuemin={0}
                aria-valuemax={100}
                aria-valuenow={meter.percent}
                className="h-2 overflow-hidden rounded-full bg-muted"
            >
                <div
                    className={cn('h-full', BAR_CLASSES[meter.tone])}
                    style={{ width: `${meter.percent}%` }}
                />
            </div>
        </div>
    );
}
