import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import CatalogResults from '@/components/organisms/catalog-results';
import CatalogTargetBanner from '@/components/organisms/catalog-target-banner';
import CompareTray from '@/components/organisms/compare-tray';
import CatalogSearchForm from '@/components/organisms/catalog-search-form';
import {
    leaveTargetSet,
    stateFromFilters,
    stateToQuery,
} from '@/domain/catalog';
import type {
    CatalogFilters,
    CatalogListItem,
    CatalogOptions,
    MySet,
    Paginated,
    SelectedSet,
    TargetSet,
} from '@/domain/catalog';
import { index } from '@/routes/catalog';
import { router } from '@inertiajs/react';

type Props = {
    filters: CatalogFilters;
    items: Paginated<CatalogListItem>;
    options: CatalogOptions;
    selectedSet: SelectedSet | null;
    targetSet: TargetSet | null;
    mySets: MySet[];
};

export default function CatalogIndex({
    filters,
    items,
    options,
    selectedSet,
    targetSet,
    mySets,
}: Props) {
    // Pagination reuses the filters the server echoed back, so it never drifts from the form.
    const goToPage = (page: number) =>
        router.get(index.url(), stateToQuery(stateFromFilters(filters), page), {
            preserveState: true,
            preserveScroll: false,
            replace: true,
        });

    const leaveAddMode = () =>
        router.get(
            index.url(),
            stateToQuery(leaveTargetSet(stateFromFilters(filters))),
            { preserveState: true, preserveScroll: true, replace: true },
        );

    return (
        <>
            <Head title="Catalogue" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Catalogue"
                    description="Tous les équipements du jeu : cherchez par nom, niveau, emplacement ou caractéristique"
                />

                {targetSet && (
                    <CatalogTargetBanner
                        targetSet={targetSet}
                        onLeave={leaveAddMode}
                    />
                )}

                <CatalogSearchForm
                    filters={filters}
                    options={options}
                    selectedSet={selectedSet}
                />

                <CatalogResults
                    items={items}
                    mySets={mySets}
                    targetSet={targetSet}
                    onPage={goToPage}
                />

                <CompareTray />
            </div>
        </>
    );
}

CatalogIndex.layout = {
    breadcrumbs: [{ title: 'Catalogue', href: index() }],
};
