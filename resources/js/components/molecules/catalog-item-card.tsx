import { Link } from '@inertiajs/react';
import ItemImage from '@/components/atoms/item-image';
import LevelBadge from '@/components/atoms/level-badge';
import CompareToggle from '@/components/molecules/compare-toggle';
import AddToSetMenu from '@/components/organisms/add-to-set-menu';
import { Card, CardContent } from '@/components/ui/card';
import { cardEffects, describeListItem } from '@/domain/catalog';
import type { CatalogListItem, MySet, TargetSet } from '@/domain/catalog';
import { show } from '@/routes/catalog';

export default function CatalogItemCard({
    item,
    mySets,
    targetSet,
}: {
    item: CatalogListItem;
    mySets: MySet[];
    targetSet: TargetSet | null;
}) {
    return (
        <Card className="h-full transition-colors hover:bg-accent/40">
            <CardContent className="flex h-full flex-col gap-3">
                <Link href={show(item.id)} className="flex gap-3" prefetch>
                    <ItemImage src={item.imageUrl} alt={item.name} />
                    <div className="min-w-0 flex-1 space-y-1">
                        <div className="flex items-start justify-between gap-2">
                            <p className="truncate font-medium">{item.name}</p>
                            <LevelBadge level={item.level} />
                        </div>
                        <p className="truncate text-xs text-muted-foreground">
                            {describeListItem(item)}
                        </p>
                        <ul className="space-y-0.5 text-xs">
                            {cardEffects(item).map((effect) => (
                                <li key={effect} className="truncate">
                                    {effect}
                                </li>
                            ))}
                        </ul>
                    </div>
                </Link>
                <div className="mt-auto flex items-center justify-between gap-2">
                    <CompareToggle id={item.id} name={item.name} />
                    <AddToSetMenu
                        kind="item"
                        id={item.id}
                        mySets={mySets}
                        targetSet={targetSet}
                        inTargetSet={item.inTargetSet ?? false}
                        label="Ajouter"
                    />
                </div>
            </CardContent>
        </Card>
    );
}
