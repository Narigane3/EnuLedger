import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import { STATUS_LABELS, STATUS_TONES } from '@/domain/sets';
import type { ItemStatus, StatusTone } from '@/domain/sets';

const TONE_CLASSES: Record<StatusTone, string> = {
    neutral: 'bg-muted text-muted-foreground',
    info: 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-200',
    success:
        'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-200',
    warning:
        'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-200',
    done: 'bg-violet-100 text-violet-800 dark:bg-violet-950 dark:text-violet-200',
};

export default function StatusBadge({ status }: { status: ItemStatus }) {
    return (
        <Badge
            variant="secondary"
            className={cn(TONE_CLASSES[STATUS_TONES[status]])}
        >
            {STATUS_LABELS[status]}
        </Badge>
    );
}
