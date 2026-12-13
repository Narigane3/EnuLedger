import { formatDate, formatSigned, snapshotDeltas } from '@/domain/stats';
import type { StatSnapshot } from '@/domain/stats';

/** Snapshots taken at each change of the set, newest first, with what changed since the previous one. */
export default function SnapshotsHistory({
    snapshots,
}: {
    snapshots: StatSnapshot[];
}) {
    if (snapshots.length === 0) {
        return (
            <p className="rounded-xl border border-dashed p-6 text-sm text-muted-foreground">
                L&apos;historique se remplit à chaque modification de
                l&apos;ensemble.
            </p>
        );
    }

    return (
        <ol className="space-y-2" data-test="snapshots">
            {snapshots.map((snapshot, index) => {
                const deltas = snapshotDeltas(snapshot, snapshots[index + 1]);

                return (
                    <li
                        key={snapshot.id}
                        className="flex flex-wrap items-baseline gap-x-4 gap-y-1 rounded-lg border px-3 py-2 text-sm"
                    >
                        <time
                            dateTime={snapshot.takenAt}
                            className="text-xs text-muted-foreground"
                        >
                            {formatDate(snapshot.takenAt)}
                        </time>
                        <span>Niveau requis {snapshot.requiredLevel}</span>
                        {snapshot.failing > 0 && (
                            <span className="text-red-600 dark:text-red-400">
                                {snapshot.failing} contrainte
                                {snapshot.failing > 1 ? 's' : ''}
                            </span>
                        )}
                        {deltas.length > 0 && (
                            <span className="text-muted-foreground">
                                {deltas
                                    .map(
                                        (d) =>
                                            `${formatSigned(d.delta)} ${d.stat}`,
                                    )
                                    .join(' · ')}
                            </span>
                        )}
                    </li>
                );
            })}
        </ol>
    );
}
