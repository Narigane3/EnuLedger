import { Badge } from '@/components/ui/badge';
import { priorityLabel } from '@/domain/purchases';

export default function PriorityBadge({
    priority,
}: {
    priority: number | null;
}) {
    if (priority === null) {
        return <span className="text-muted-foreground">—</span>;
    }

    return (
        <Badge variant={priority === 1 ? 'default' : 'secondary'}>
            {priorityLabel(priority)}
        </Badge>
    );
}
