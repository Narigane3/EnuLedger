import { Link } from '@inertiajs/react';
import ItemImage from '@/components/atoms/item-image';
import LevelBadge from '@/components/atoms/level-badge';
import { Button } from '@/components/ui/button';
import { piecesLabel } from '@/domain/catalog';
import type { CatalogSet } from '@/domain/catalog';
import { index, show } from '@/routes/catalog';

export default function SetBonusesPanel({ set }: { set: CatalogSet }) {
    return (
        <div className="space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <p className="text-sm text-muted-foreground">
                    {set.itemsCount} pièces · niveau {set.level}
                </p>
                <Button variant="outline" size="sm" asChild>
                    <Link href={index({ query: { set: set.id } })}>
                        Voir toutes les pièces
                    </Link>
                </Button>
            </div>

            <dl className="space-y-3 text-sm">
                {set.bonuses.map((bonus) => (
                    <div key={bonus.pieces}>
                        <dt className="font-medium">
                            {piecesLabel(bonus.pieces)}
                        </dt>
                        <dd>
                            <ul className="text-muted-foreground">
                                {bonus.effects.map((effect) => (
                                    <li key={effect}>{effect}</li>
                                ))}
                            </ul>
                        </dd>
                    </div>
                ))}
            </dl>

            <ul className="grid gap-2 sm:grid-cols-2">
                {set.pieces.map((piece) => (
                    <li key={piece.id}>
                        <Link
                            href={show(piece.id)}
                            className="flex items-center gap-2 rounded-md p-1 hover:bg-accent/40"
                        >
                            <ItemImage
                                src={piece.imageUrl}
                                alt={piece.name}
                                className="size-10"
                            />
                            <span className="flex-1 truncate text-sm">
                                {piece.name}
                            </span>
                            <LevelBadge level={piece.level} />
                        </Link>
                    </li>
                ))}
            </ul>
        </div>
    );
}
