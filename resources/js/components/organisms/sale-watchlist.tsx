import { Link } from '@inertiajs/react';
import KamasText from '@/components/atoms/kamas-text';
import {
    describeListingAge,
    isStaleListing,
    itemAnchor,
} from '@/domain/purchases';
import type { WatchlistItem } from '@/domain/purchases';
import { show } from '@/routes/sets';
import { cn } from '@/lib/utils';

/** Items currently for sale: theoretical figures, not realized until the item is marked sold. */
export default function SaleWatchlist({ items }: { items: WatchlistItem[] }) {
    if (items.length === 0) {
        return (
            <p className="rounded-xl border border-dashed p-6 text-sm text-muted-foreground">
                Aucun item en vente pour le moment.
            </p>
        );
    }

    return (
        <ul className="divide-y rounded-xl border">
            {items.map((item) => {
                const stale = isStaleListing(item);

                return (
                    <li
                        key={item.setItemId}
                        className="flex flex-wrap items-center gap-x-6 gap-y-1 p-3 text-sm"
                    >
                        <div className="min-w-48 flex-1">
                            <Link
                                href={`${show.url(item.setId)}${itemAnchor(item.setItemId)}`}
                                className="font-medium underline-offset-4 hover:underline"
                            >
                                {item.name ?? 'Item sans nom'}
                            </Link>
                            <p className="text-xs text-muted-foreground">
                                {item.setName} · {item.characterName}
                            </p>
                        </div>
                        <div className="italic">
                            <p className="text-xs text-muted-foreground not-italic">
                                Prix théorique
                            </p>
                            <KamasText value={item.salePrice} />
                        </div>
                        <div>
                            <p className="text-xs text-muted-foreground">
                                Taxe payée
                            </p>
                            <KamasText value={item.taxPaid} />
                        </div>
                        <div className="italic">
                            <p className="text-xs text-muted-foreground not-italic">
                                Net théorique
                            </p>
                            <KamasText value={item.netResale} />
                        </div>
                        <p
                            className={cn(
                                'text-xs',
                                stale
                                    ? 'font-medium text-amber-600 dark:text-amber-400'
                                    : 'text-muted-foreground',
                            )}
                        >
                            {describeListingAge(item.daysListed)}
                            {stale &&
                                ' · pensez à baisser le prix ou à remettre en vente'}
                        </p>
                    </li>
                );
            })}
        </ul>
    );
}
