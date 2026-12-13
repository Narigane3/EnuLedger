import { Head, Link, router } from '@inertiajs/react';
import Heading from '@/components/heading';
import CompareTable from '@/components/organisms/compare-table';
import CompareTray from '@/components/organisms/compare-tray';
import { Button } from '@/components/ui/button';
import { COMPARE_MIN, withoutItem } from '@/domain/catalog';
import type {
    CompareItem,
    CompareRow,
    CompareWeaponRow,
    MySet,
} from '@/domain/catalog';
import { compare, index } from '@/routes/catalog';

type Props = {
    items: CompareItem[];
    rows: CompareRow[];
    weapon: CompareWeaponRow[];
    levels: number[];
    mySets: MySet[];
};

export default function CatalogCompare({ items, rows, weapon, mySets }: Props) {
    const ids = items.map((item) => item.id);

    // Removing an item rebuilds the URL; below two items the comparison makes no sense.
    const remove = (id: number) => {
        const rest = withoutItem(ids, id);

        router.get(
            rest.length >= COMPARE_MIN
                ? compare.url({ query: { ids: rest } })
                : index.url(),
        );
    };

    return (
        <>
            <Head title="Comparer des items" />

            <div className="space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Comparer des items"
                        description="Caractéristiques côte à côte, la meilleure valeur est mise en avant"
                    />
                    <Button variant="outline" asChild>
                        <Link href={index()}>Retour au catalogue</Link>
                    </Button>
                </div>

                <CompareTable
                    items={items}
                    rows={rows}
                    weapon={weapon}
                    mySets={mySets}
                    canRemove={items.length > COMPARE_MIN}
                    onRemove={remove}
                />

                <CompareTray />
            </div>
        </>
    );
}

CatalogCompare.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Catalogue', href: index() },
        {
            title: 'Comparaison',
            href: compare({ query: { ids: props.items.map((i) => i.id) } }),
        },
    ],
});
