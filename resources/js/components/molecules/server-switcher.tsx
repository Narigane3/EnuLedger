import { router } from '@inertiajs/react';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { Reference } from '@/domain/trading';

/** Prices and stock never mix between servers: every trading page works on one server at a time. */
export default function ServerSwitcher({
    servers,
    current,
    url,
    query = {},
}: {
    servers: Reference[];
    current: Reference | null;
    url: string;
    query?: Record<string, string | number>;
}) {
    return (
        <div className="flex items-center gap-2">
            <span className="text-sm text-muted-foreground">Serveur</span>
            <Select
                value={current ? String(current.id) : undefined}
                onValueChange={(value) =>
                    router.get(
                        url,
                        { ...query, server: value },
                        { preserveState: true, preserveScroll: true },
                    )
                }
            >
                <SelectTrigger className="w-48" aria-label="Serveur">
                    <SelectValue placeholder="Choisir un serveur" />
                </SelectTrigger>
                <SelectContent>
                    {servers.map((server) => (
                        <SelectItem key={server.id} value={String(server.id)}>
                            {server.name}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </div>
    );
}
