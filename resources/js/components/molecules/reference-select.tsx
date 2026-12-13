import FormField from '@/components/molecules/form-field';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

export type ReferenceOption = { id: number; name: string };

export default function ReferenceSelect({
    id,
    name,
    label,
    placeholder,
    options,
    defaultValue,
    error,
}: {
    id: string;
    name: string;
    label: string;
    placeholder: string;
    options: ReferenceOption[];
    defaultValue?: number;
    error?: string;
}) {
    return (
        <FormField id={id} label={label} error={error}>
            <Select
                name={name}
                defaultValue={
                    defaultValue === undefined
                        ? undefined
                        : String(defaultValue)
                }
                required
            >
                <SelectTrigger id={id} className="w-full">
                    <SelectValue placeholder={placeholder} />
                </SelectTrigger>
                <SelectContent>
                    {options.map((option) => (
                        <SelectItem key={option.id} value={String(option.id)}>
                            {option.name}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </FormField>
    );
}
