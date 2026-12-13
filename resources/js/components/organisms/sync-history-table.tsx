import SyncStatusBadge from '@/components/atoms/sync-status-badge';
import { formatDateTime, syncDuration } from '@/domain/admin';
import type { CatalogSyncRow } from '@/domain/admin';

export default function SyncHistoryTable({
    syncs,
}: {
    syncs: CatalogSyncRow[];
}) {
    if (syncs.length === 0) {
        return (
            <p className="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">
                Aucune synchronisation pour le moment.
            </p>
        );
    }

    return (
        <div className="overflow-x-auto rounded-lg border">
            <table className="w-full text-sm">
                <thead className="bg-muted/50 text-left text-xs text-muted-foreground">
                    <tr>
                        <th className="p-3 font-medium">Début</th>
                        <th className="p-3 font-medium">Statut</th>
                        <th className="p-3 font-medium">Version</th>
                        <th className="p-3 font-medium">Objets</th>
                        <th className="p-3 font-medium">Panoplies</th>
                        <th className="p-3 font-medium">Appels API</th>
                        <th className="p-3 font-medium">Durée</th>
                    </tr>
                </thead>
                <tbody className="divide-y">
                    {syncs.map((sync) => (
                        <tr key={sync.id} className="align-top">
                            <td className="p-3 whitespace-nowrap">
                                {formatDateTime(sync.startedAt)}
                            </td>
                            <td className="p-3">
                                <SyncStatusBadge status={sync.status} />
                                {sync.error && (
                                    <p className="mt-1 max-w-xs text-xs break-words text-red-600 dark:text-red-400">
                                        {sync.error}
                                    </p>
                                )}
                            </td>
                            <td className="p-3">{sync.gameVersion ?? '—'}</td>
                            <td className="p-3">{sync.itemsCount}</td>
                            <td className="p-3">{sync.setsCount}</td>
                            <td className="p-3">{sync.apiCalls}</td>
                            <td className="p-3">{syncDuration(sync)}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
