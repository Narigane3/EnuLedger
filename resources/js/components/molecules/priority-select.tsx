import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { PRIORITIES } from '@/domain/sets';

const NONE = 'none';

export default function PrioritySelect({
    value,
    onChange,
}: {
    value: number | null;
    onChange: (priority: number | null) => void;
}) {
    return (
        <Select
            value={value === null ? NONE : String(value)}
            onValueChange={(next) =>
                onChange(next === NONE ? null : Number(next))
            }
        >
            <SelectTrigger className="h-8 w-20" aria-label="Priorité">
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                <SelectItem value={NONE}>—</SelectItem>
                {PRIORITIES.map((priority) => (
                    <SelectItem key={priority} value={String(priority)}>
                        {priority}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}
