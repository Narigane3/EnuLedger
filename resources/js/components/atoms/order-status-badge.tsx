import { Badge } from '@/components/ui/badge';
import { orderStatusLabel } from '@/domain/trading';
import type { ClosedOrderStatus } from '@/domain/trading';

export default function OrderStatusBadge({
    status,
}: {
    status: ClosedOrderStatus;
}) {
    return (
        <Badge variant={status === 'sold' ? 'default' : 'secondary'}>
            {orderStatusLabel(status)}
        </Badge>
    );
}
