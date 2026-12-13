import { useState } from 'react';
import DaysLeftBadge from '@/components/atoms/days-left-badge';
import { Button } from '@/components/ui/button';
import { formatDateTime } from '@/domain/admin';
import { restoreTrashed } from '@/domain/trash';
import type { TrashKind } from '@/domain/trash';

export default function TrashRow({
    kind,
    id,
    title,
    subtitle,
    deletedAt,
    daysLeft,
}: {
    kind: TrashKind;
    id: number;
    title: string;
    subtitle: string;
    deletedAt: string;
    daysLeft: number;
}) {
    const [processing, setProcessing] = useState(false);

    return (
        <li className="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3">
            <div className="min-w-0 space-y-0.5">
                <p className="truncate font-medium">{title}</p>
                <p className="text-sm text-muted-foreground">{subtitle}</p>
                <p className="text-xs text-muted-foreground">
                    Supprimé le {formatDateTime(deletedAt)}
                </p>
            </div>
            <div className="flex items-center gap-3">
                <DaysLeftBadge daysLeft={daysLeft} />
                <Button
                    size="sm"
                    disabled={processing}
                    onClick={() => {
                        setProcessing(true);
                        restoreTrashed(kind, id, () => setProcessing(false));
                    }}
                    data-test={`restore-${kind}-${id}`}
                >
                    Restaurer
                </Button>
            </div>
        </li>
    );
}
