import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

/** Label + value + optional hint. `theoretical` styles figures that are not realized yet. */
export default function LedgerStat({
    label,
    children,
    hint,
    theoretical = false,
}: {
    label: string;
    children: ReactNode;
    hint?: string;
    theoretical?: boolean;
}) {
    return (
        <div
            className={cn(
                'space-y-1 rounded-lg border p-3',
                theoretical && 'border-dashed bg-muted/40 italic',
            )}
        >
            <p className="text-xs text-muted-foreground">{label}</p>
            <p className="text-base">{children}</p>
            {hint && <p className="text-xs text-muted-foreground">{hint}</p>}
        </div>
    );
}
