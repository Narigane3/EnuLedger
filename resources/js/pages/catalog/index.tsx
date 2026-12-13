import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import CatalogResults from '@/components/organisms/catalog-results';
import CatalogSearchForm from '@/components/organisms/catalog-search-form';
import { stateFromFilters, stateToQuery } from '@/domain/catalog';
import type {
    CatalogFilters,
    CatalogListItem,
    CatalogOptions,
    Paginated,
    SelectedSet,
} from '@/domain/catalog';
import { index } from '@/routes/catalog';
import { router } from '@inertiajs/react';

type Props = {
    filters: CatalogFilters;
    items: Paginated<CatalogListItem>;
    options: CatalogOptions;
    selectedSet: SelectedSet | null;
};

export default function CatalogIndex({
    filters,
    items,
    options,
    selectedSet,
}: Props) {
    // Pagination reuses the filters the server echoed back, so it never drifts from the form.
    const goToPage = (page: number) =>
        router.get(index.url(), stateToQuery(stateFromFilters(filters), page), {
            preserveState: true,
            preserveScroll: false,
            replace: true,
        });

    return (
        <>
            <Head title="Catalogue" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Catalogue"
                    description="Tous les équipements du jeu : cherchez par nom, niveau, emplacement ou caractéristique"
                />

                <CatalogSearchForm
                    filters={filters}
                    options={options}
                    selectedSet={selectedSet}
                />

                <CatalogResults items={items} onPage={goToPage} />
            </div>
        </>
    );
}

CatalogIndex.layout = {
    breadcrumbs: [{ title: 'Catalogue', href: index() }],
};
