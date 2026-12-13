import { Badge } from '@/components/ui/badge';
import { planStatusLabel } from '@/domain/production';
import type { PlanStatus } from '@/domain/production';

export default function PlanStatusBadge({ status }: { status: PlanStatus }) {
    return (
        <Badge variant={status === 'crafted' ? 'default' : 'secondary'}>
            {planStatusLabel(status)}
        </Badge>
    );
}
