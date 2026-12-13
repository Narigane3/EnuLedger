import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';

/** One choice among a few, e.g. "Prévu / Réel". Ignores the empty value Radix sends when the active item is clicked again. */
export default function SegmentedControl<T extends string>({
    label,
    value,
    options,
    onChange,
}: {
    label: string;
    value: T;
    options: { value: T; label: string }[];
    onChange: (value: T) => void;
}) {
    return (
        <div className="space-y-1">
            <p className="text-xs text-muted-foreground">{label}</p>
            <ToggleGroup
                type="single"
                variant="outline"
                size="sm"
                value={value}
                onValueChange={(next) => next && onChange(next as T)}
                aria-label={label}
            >
                {options.map((option) => (
                    <ToggleGroupItem key={option.value} value={option.value}>
                        {option.label}
                    </ToggleGroupItem>
                ))}
            </ToggleGroup>
        </div>
    );
}
