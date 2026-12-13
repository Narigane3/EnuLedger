import FormField from '@/components/molecules/form-field';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { LOT_SIZES } from '@/domain/trading';

export default function LotSizeSelect({
    id,
    value,
    onChange,
    error,
}: {
    id: string;
    value: string;
    onChange: (value: string) => void;
    error?: string;
}) {
    return (
        <FormField id={id} label="Taille du lot" error={error}>
            <Select value={value} onValueChange={onChange}>
                <SelectTrigger id={id} className="w-full">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    {LOT_SIZES.map((size) => (
                        <SelectItem key={size} value={String(size)}>
                            {size === 1 ? 'À l’unité' : `Lot de ${size}`}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </FormField>
    );
}
