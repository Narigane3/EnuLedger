import StatusBadge from '@/components/atoms/status-badge';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { STATUS_ORDER, canTransition } from '@/domain/sets';
import { STATUS_LABELS } from '@/domain/sets';
import type { ItemStatus } from '@/domain/sets';

export default function StatusSelect({
    value,
    onChange,
}: {
    value: ItemStatus;
    onChange: (status: ItemStatus) => void;
}) {
    return (
        <Select
            value={value}
            onValueChange={(next) => onChange(next as ItemStatus)}
        >
            <SelectTrigger
                className="h-8 w-32"
                aria-label="Statut"
                data-test="item-status"
            >
                <SelectValue>
                    <StatusBadge status={value} />
                </SelectValue>
            </SelectTrigger>
            <SelectContent>
                {STATUS_ORDER.map((status) => (
                    <SelectItem
                        key={status}
                        value={status}
                        disabled={!canTransition(value, status)}
                    >
                        {STATUS_LABELS[status]}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}
