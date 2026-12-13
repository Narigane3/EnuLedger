import { AlertTriangle } from 'lucide-react';
import ConstraintLine from '@/components/molecules/constraint-line';
import { bannerMessage } from '@/domain/stats';
import type { StatsSummary } from '@/domain/stats';
import type { SetItem } from '@/domain/sets';

/** Banner of the set page when conditions are not satisfied, with the list of the items concerned. */
export default function ConstraintsBanner({
    summary,
    items,
}: {
    summary: StatsSummary;
    items: SetItem[];
}) {
    if (summary.failing === 0) {
        return null;
    }

    const names = new Map(
        items.map((item) => [item.id, item.name ?? 'Sans nom']),
    );

    return (
        <div
            className="space-y-2 rounded-xl border border-red-300 bg-red-50 p-4 dark:border-red-900 dark:bg-red-950/30"
            role="alert"
            data-test="constraints-banner"
        >
            <p className="flex items-center gap-2 text-sm font-medium text-red-700 dark:text-red-300">
                <AlertTriangle className="size-4" />
                {bannerMessage(summary.failing)} (niveau de référence{' '}
                {summary.referenceLevel})
            </p>
            <ul className="space-y-2">
                {summary.constraints.map((entry) => (
                    <li key={entry.itemId} className="text-sm">
                        <a
                            href={`#item-${entry.itemId}`}
                            className="font-medium hover:underline"
                        >
                            {names.get(entry.itemId)}
                        </a>
                        <ul className="mt-1 space-y-1 pl-2">
                            {entry.results.map((result, index) => (
                                <ConstraintLine key={index} result={result} />
                            ))}
                        </ul>
                    </li>
                ))}
            </ul>
        </div>
    );
}
