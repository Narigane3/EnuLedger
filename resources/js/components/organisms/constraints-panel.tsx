import { Link } from '@inertiajs/react';
import ConstraintLine from '@/components/molecules/constraint-line';
import { sortConstraints } from '@/domain/stats';
import type { ItemConstraints } from '@/domain/stats';
import { show } from '@/routes/sets';

/** Conditions of the counted items: the ones that are not satisfied come first. */
export default function ConstraintsPanel({
    constraints,
    setId,
    referenceLevel,
}: {
    constraints: ItemConstraints[];
    setId: number;
    referenceLevel: number;
}) {
    const items = sortConstraints(constraints);

    if (items.length === 0) {
        return (
            <p
                className="rounded-xl border border-dashed p-6 text-sm text-muted-foreground"
                data-test="no-constraint"
            >
                Aucune contrainte à signaler : toutes les conditions
                d&apos;équipement connues sont respectées.
            </p>
        );
    }

    return (
        <ul className="space-y-3">
            {items.map((item) => (
                <li
                    key={item.itemId}
                    className="space-y-2 rounded-xl border p-3"
                    data-test="constraint-item"
                >
                    <Link
                        href={`${show.url(setId)}#item-${item.itemId}`}
                        className="text-sm font-medium hover:underline"
                    >
                        {item.name}
                    </Link>
                    <ul className="space-y-1">
                        {item.results
                            .filter((result) => result.status !== 'ok')
                            .map((result, index) => (
                                <ConstraintLine
                                    key={index}
                                    result={result}
                                    setId={setId}
                                    referenceLevel={referenceLevel}
                                />
                            ))}
                    </ul>
                </li>
            ))}
        </ul>
    );
}
