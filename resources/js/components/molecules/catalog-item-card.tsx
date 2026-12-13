import { Link } from '@inertiajs/react';
import ItemImage from '@/components/atoms/item-image';
import LevelBadge from '@/components/atoms/level-badge';
import { Card, CardContent } from '@/components/ui/card';
import { cardEffects, describeListItem } from '@/domain/catalog';
import type { CatalogListItem } from '@/domain/catalog';
import { show } from '@/routes/catalog';

export default function CatalogItemCard({ item }: { item: CatalogListItem }) {
    return (
        <Link href={show(item.id)} className="block" prefetch>
            <Card className="h-full transition-colors hover:bg-accent/40">
                <CardContent className="flex gap-3">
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
                </CardContent>
            </Card>
        </Link>
    );
}
