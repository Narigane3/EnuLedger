import { Badge } from '@/components/ui/badge';
import { SYNC_STATUS_LABELS, syncTone } from '@/domain/admin';
import type { SyncStatus } from '@/domain/admin';
import { cn } from '@/lib/utils';

const TONE_CLASSES = {
    good: 'border-transparent bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
    bad: 'border-transparent bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
    warning:
        'border-transparent bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
    neutral: '',
} as const;

export default function SyncStatusBadge({ status }: { status: SyncStatus }) {
    return (
        <Badge
            variant={syncTone(status) === 'neutral' ? 'secondary' : 'outline'}
            className={cn(TONE_CLASSES[syncTone(status)])}
        >
            {SYNC_STATUS_LABELS[status]}
        </Badge>
    );
}
