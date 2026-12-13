import { X } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { StatFilterDraft } from '@/domain/catalog';

export default function StatFilterRow({
    row,
    stats,
    onChange,
    onRemove,
}: {
    row: StatFilterDraft;
    stats: string[];
    onChange: (patch: Partial<StatFilterDraft>) => void;
    onRemove: () => void;
}) {
    return (
        <div className="flex items-center gap-2">
            <Select
                value={row.stat === '' ? undefined : row.stat}
                onValueChange={(stat) => onChange({ stat })}
            >
                <SelectTrigger className="w-48" aria-label="Caractéristique">
                    <SelectValue placeholder="Caractéristique" />
                </SelectTrigger>
                <SelectContent>
                    {stats.map((stat) => (
                        <SelectItem key={stat} value={stat}>
                            {stat}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
            <span className="text-sm text-muted-foreground">≥</span>
            <Input
                type="number"
                inputMode="numeric"
                className="w-24"
                aria-label="Valeur minimale"
                placeholder="Min"
                value={row.min}
                onChange={(event) => onChange({ min: event.target.value })}
            />
            <Button
                type="button"
                variant="ghost"
                size="icon"
                aria-label="Retirer ce filtre"
                onClick={onRemove}
            >
                <X className="size-4" />
            </Button>
        </div>
    );
}
