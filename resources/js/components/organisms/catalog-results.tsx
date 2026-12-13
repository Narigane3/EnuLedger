import CatalogItemCard from '@/components/molecules/catalog-item-card';
import PaginationBar from '@/components/molecules/pagination-bar';
import { resultsLabel } from '@/domain/catalog';
import type {
    CatalogListItem,
    MySet,
    Paginated,
    TargetSet,
} from '@/domain/catalog';

export default function CatalogResults({
    items,
    mySets,
    targetSet,
    onPage,
}: {
    items: Paginated<CatalogListItem>;
    mySets: MySet[];
    targetSet: TargetSet | null;
    onPage: (page: number) => void;
}) {
    if (items.total === 0) {
        return (
            <div className="rounded-xl border border-dashed p-10 text-center text-muted-foreground">
                Aucun item ne correspond à cette recherche.
            </div>
        );
    }

    return (
        <section className="space-y-4" aria-live="polite">
            <p className="text-sm text-muted-foreground">
                {resultsLabel(items.total)}
            </p>
            <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                {items.data.map((item) => (
                    <CatalogItemCard
                        key={item.id}
                        item={item}
                        mySets={mySets}
                        targetSet={targetSet}
                    />
                ))}
            </div>
            <PaginationBar
                page={items.current_page}
                lastPage={items.last_page}
                onPage={onPage}
            />
        </section>
    );
}
