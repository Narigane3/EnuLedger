import { Head, Link, router } from '@inertiajs/react';
import Heading from '@/components/heading';
import SegmentedControl from '@/components/molecules/segmented-control';
import SetCompareTable from '@/components/organisms/set-compare-table';
import { Button } from '@/components/ui/button';
import {
    compareSetsQuery,
    SET_COMPARE_MIN,
    VIEW_OPTIONS,
    withoutSet,
} from '@/domain/stats';
import type {
    CompareSetRow,
    CompareSetSummary,
    StatsView,
} from '@/domain/stats';
import { index } from '@/routes/characters';
import { compare } from '@/routes/sets';

type Props = {
    sets: CompareSetSummary[];
    rows: CompareSetRow[];
    view: StatsView;
};

export default function SetsCompare({ sets, rows, view }: Props) {
    const ids = sets.map((set) => set.id);

    const go = (nextIds: number[], nextView: StatsView) =>
        router.get(
            nextIds.length >= SET_COMPARE_MIN
                ? compare.url({ query: compareSetsQuery(nextIds, nextView) })
                : index.url(),
        );

    return (
        <>
            <Head title="Comparer des ensembles" />

            <div className="space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Comparer des ensembles"
                        description="Caractéristiques totales, niveau requis, contraintes et coût net côte à côte"
                    />
                    <Button variant="outline" asChild>
                        <Link href={index()}>Retour aux personnages</Link>
                    </Button>
                </div>

                <SegmentedControl
                    label="Items pris en compte"
                    value={view}
                    options={VIEW_OPTIONS}
                    onChange={(next) => go(ids, next)}
                />

                <SetCompareTable
                    sets={sets}
                    rows={rows}
                    canRemove={sets.length > SET_COMPARE_MIN}
                    onRemove={(id) => go(withoutSet(ids, id), view)}
                />
            </div>
        </>
    );
}

SetsCompare.layout = {
    breadcrumbs: [
        { title: 'Personnages', href: index() },
        { title: 'Comparer des ensembles', href: compare() },
    ],
};
