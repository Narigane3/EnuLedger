import { useEffect, useState } from 'react';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { describeEvent, formatDateTime } from '@/domain/sets';
import type { ItemEvent, SetItem } from '@/domain/sets';
import { history } from '@/routes/items';

type State = { loading: boolean; events: ItemEvent[]; failed: boolean };

export default function ItemHistoryDialog({
    item,
    onClose,
}: {
    item: SetItem | null;
    onClose: () => void;
}) {
    const [state, setState] = useState<State>({
        loading: false,
        events: [],
        failed: false,
    });

    useEffect(() => {
        if (!item) {
            return;
        }

        const controller = new AbortController();
        setState({ loading: true, events: [], failed: false });

        fetch(history.url(item.id), {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        })
            .then((response) => {
                if (!response.ok) {
                    throw new Error(String(response.status));
                }

                return response.json() as Promise<ItemEvent[]>;
            })
            .then((events) =>
                setState({ loading: false, events, failed: false }),
            )
            .catch((error: unknown) => {
                if (!(error instanceof DOMException)) {
                    setState({ loading: false, events: [], failed: true });
                }
            });

        return () => controller.abort();
    }, [item]);

    return (
        <Dialog
            open={item !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        Historique : {item?.name ?? item?.slot.name}
                    </DialogTitle>
                    <DialogDescription>
                        Du plus récent au plus ancien.
                    </DialogDescription>
                </DialogHeader>

                {state.loading && (
                    <p className="text-sm text-muted-foreground">Chargement…</p>
                )}
                {state.failed && (
                    <p className="text-sm text-red-600">
                        Impossible de charger l&apos;historique.
                    </p>
                )}
                {!state.loading &&
                    !state.failed &&
                    state.events.length === 0 && (
                        <p className="text-sm text-muted-foreground">
                            Aucun événement pour le moment.
                        </p>
                    )}

                <ol className="max-h-80 space-y-2 overflow-y-auto text-sm">
                    {state.events.map((event) => (
                        <li
                            key={event.id}
                            className="flex justify-between gap-4 border-b pb-2"
                        >
                            <span>{describeEvent(event)}</span>
                            <time className="shrink-0 text-xs text-muted-foreground">
                                {formatDateTime(event.occurredAt)}
                            </time>
                        </li>
                    ))}
                </ol>
            </DialogContent>
        </Dialog>
    );
}
