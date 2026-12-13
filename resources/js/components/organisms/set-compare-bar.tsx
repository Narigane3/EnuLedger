import { Link } from '@inertiajs/react';
import { X } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    canCompareSets,
    compareSetsQuery,
    useSetCompareSelection,
} from '@/domain/stats';
import { compare } from '@/routes/sets';

/** Bar listing the sets picked for comparison. Hidden while nothing is selected. */
export default function SetCompareBar() {
    const { selection, toggle, clear } = useSetCompareSelection();

    if (selection.length === 0) {
        return null;
    }

    return (
        <div
            className="flex flex-wrap items-center gap-3 rounded-xl border bg-muted/40 p-3"
            data-test="set-compare-bar"
        >
            <p className="text-sm font-medium">
                {selection.length} ensemble{selection.length > 1 ? 's' : ''}{' '}
                sélectionné{selection.length > 1 ? 's' : ''}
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
            {canCompareSets(selection) ? (
                <Button size="sm" asChild>
                    <Link
                        href={compare({
                            query: compareSetsQuery(
                                selection.map((item) => item.id),
                            ),
                        })}
                        data-test="compare-sets"
                    >
                        Comparer
                    </Link>
                </Button>
            ) : (
                <Button size="sm" disabled>
                    Comparer (2 ensembles minimum)
                </Button>
            )}
        </div>
    );
}
