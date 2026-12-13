import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { ROLE_OPTIONS } from '@/domain/admin';
import type { Role } from '@/domain/admin';

export default function RoleSelect({
    value,
    disabled,
    label,
    onChange,
}: {
    value: Role;
    disabled?: boolean;
    label: string;
    onChange: (role: Role) => void;
}) {
    return (
        <Select
            value={value}
            disabled={disabled}
            onValueChange={(next) => onChange(next as Role)}
        >
            <SelectTrigger className="w-44" aria-label={label}>
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                {ROLE_OPTIONS.map((option) => (
                    <SelectItem key={option.value} value={option.value}>
                        {option.label}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}
