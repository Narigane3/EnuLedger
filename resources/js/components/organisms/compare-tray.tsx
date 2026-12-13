import { Link } from '@inertiajs/react';
import { X } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    canCompare,
    compareIds,
    selectionLabel,
    useCompareSelection,
} from '@/domain/catalog';
import { compare } from '@/routes/catalog';

/** Sticky bar listing the items picked for comparison. Hidden while nothing is selected. */
export default function CompareTray() {
    const { selection, toggle, clear } = useCompareSelection();

    if (selection.length === 0) {
        return null;
    }

    return (
        <div
            className="sticky bottom-0 z-20 -mx-4 border-t bg-background/95 p-3 shadow-lg backdrop-blur"
            data-test="compare-tray"
        >
            <div className="flex flex-wrap items-center gap-3">
                <p className="text-sm font-medium">
                    {selectionLabel(selection)}
                </p>
                <ul className="flex flex-1 flex-wrap gap-2">
                    {selection.map((item) => (
                        <li
                            key={item.id}
                            className="flex items-center gap-1 rounded-full border px-2 py-0.5 text-xs"
                        >
                            {item.name}
                            <button
                                type="button"
                                aria-label={`Retirer ${item.name} de la comparaison`}
                                onClick={() => toggle(item)}
                            >
                                <X className="size-3" />
                            </button>
                        </li>
                    ))}
                </ul>
                <Button variant="ghost" size="sm" onClick={clear}>
                    Vider
                </Button>
                {canCompare(selection) ? (
                    <Button size="sm" asChild>
                        <Link
                            href={compare({
                                query: { ids: compareIds(selection) },
                            })}
                        >
                            Comparer
                        </Link>
                    </Button>
                ) : (
                    <Button size="sm" disabled>
                        Comparer (2 items minimum)
                    </Button>
                )}
            </div>
        </div>
    );
}
