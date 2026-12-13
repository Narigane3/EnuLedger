import FormField from '@/components/molecules/form-field';
import { Input } from '@/components/ui/input';
import { formatKamas, parseKamas } from '@/domain/sets';

/** Controlled free-text kama field with its form label, server error and a parsed-value hint. */
export default function KamasField({
    id,
    label,
    value,
    onChange,
    error,
    hint,
}: {
    id: string;
    label: string;
    value: string;
    onChange: (value: string) => void;
    error?: string;
    hint?: string;
}) {
    const parsed = parseKamas(value);
    const invalid = value.trim() !== '' && parsed === null;

    return (
        <FormField
            id={id}
            label={label}
            error={error ?? (invalid ? 'Montant illisible.' : undefined)}
        >
            <Input
                id={id}
                value={value}
                onChange={(event) => onChange(event.target.value)}
                aria-invalid={invalid}
                placeholder="ex. 90k, 1 295 000 K"
                inputMode="text"
            />
            {(hint ?? (parsed !== null ? formatKamas(parsed) : null)) && (
                <p className="text-xs text-muted-foreground">
                    {hint ?? formatKamas(parsed)}
                </p>
            )}
        </FormField>
    );
}
