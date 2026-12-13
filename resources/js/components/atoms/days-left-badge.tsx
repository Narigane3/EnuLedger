import { Badge } from '@/components/ui/badge';
import { daysLeftLabel, isUrgent } from '@/domain/trash';

/** Days before a trashed item is purged for good: red under five days. */
export default function DaysLeftBadge({ daysLeft }: { daysLeft: number }) {
    return (
        <Badge variant={isUrgent(daysLeft) ? 'destructive' : 'secondary'}>
            {daysLeftLabel(daysLeft)}
        </Badge>
    );
}
