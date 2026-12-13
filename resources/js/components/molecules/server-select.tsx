import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { Reference } from '@/domain/production';

/** Controlled server select. Prices, stock and plans never mix between servers. */
export default function ServerSelect({
    servers,
    value,
    onChange,
    label = 'Serveur',
}: {
    servers: Reference[];
    value: number | null;
    onChange: (serverId: number) => void;
    label?: string;
}) {
    return (
        <Select
            value={value === null ? undefined : String(value)}
            onValueChange={(next) => onChange(Number(next))}
        >
            <SelectTrigger className="w-44" aria-label={label}>
                <SelectValue placeholder="Serveur" />
            </SelectTrigger>
            <SelectContent>
                {servers.map((server) => (
                    <SelectItem key={server.id} value={String(server.id)}>
                        {server.name}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}
