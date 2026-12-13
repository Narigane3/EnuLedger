import StatusBadge from '@/components/atoms/status-badge';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { ImportStatusOption } from '@/domain/import';
import type { ItemStatus } from '@/domain/sets';

/** Every status is allowed here: an import creates lines directly, it is not a status transition. */
export default function ImportStatusSelect({
    value,
    options,
    onChange,
}: {
    value: ItemStatus;
    options: ImportStatusOption[];
    onChange: (status: ItemStatus) => void;
}) {
    return (
        <Select
            value={value}
            onValueChange={(next) => onChange(next as ItemStatus)}
        >
            <SelectTrigger className="h-8 w-32" aria-label="Statut">
                <SelectValue>
                    <StatusBadge status={value} />
                </SelectValue>
            </SelectTrigger>
            <SelectContent>
                {options.map((option) => (
                    <SelectItem key={option.value} value={option.value}>
                        {option.label}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}
