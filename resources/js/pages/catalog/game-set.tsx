import { Head, Link } from '@inertiajs/react';
import ItemImage from '@/components/atoms/item-image';
import LevelBadge from '@/components/atoms/level-badge';
import Heading from '@/components/heading';
import AddToSetMenu from '@/components/organisms/add-to-set-menu';
import CompareTray from '@/components/organisms/compare-tray';
import SetBonusesPanel from '@/components/organisms/set-bonuses-panel';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { piecesLabel } from '@/domain/catalog';
import type { GameSetDetail, MySet } from '@/domain/catalog';
import { compare, index, show } from '@/routes/catalog';
import { show as showGameSet } from '@/routes/catalog/game-sets';

type Props = {
    gameSet: GameSetDetail;
    mySets: MySet[];
};

export default function CatalogGameSet({ gameSet, mySets }: Props) {
    const compareIds = gameSet.pieces.slice(0, 4).map((piece) => piece.id);

    return (
        <>
            <Head title={gameSet.name} />

            <div className="space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title={gameSet.name}
                        description={`${piecesLabel(gameSet.itemsCount)} · niveau ${gameSet.level}`}
                    />
                    <div className="flex flex-wrap gap-2">
                        {compareIds.length >= 2 && (
                            <Button variant="outline" asChild>
                                <Link
                                    href={compare({
                                        query: { ids: compareIds },
                                    })}
                                >
                                    Comparer les pièces
                                </Link>
                            </Button>
                        )}
                        <AddToSetMenu
                            kind="game-set"
                            id={gameSet.id}
                            mySets={mySets}
                            size="default"
                            label="Ajouter toute la panoplie"
                        />
                    </div>
                </div>

                <div className="grid gap-4 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Bonus de panoplie</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <SetBonusesPanel
                                mySets={mySets}
                                showActions={false}
                                set={{
                                    id: gameSet.id,
                                    name: gameSet.name,
                                    level: gameSet.level,
                                    itemsCount: gameSet.itemsCount,
                                    bonuses: gameSet.bonuses,
                                    pieces: [],
                                }}
                            />
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Pièces</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <ul className="space-y-2">
                                {gameSet.pieces.map((piece) => (
                                    <li
                                        key={piece.id}
                                        className="flex items-center gap-2"
                                    >
                                        <Link
                                            href={show(piece.id)}
                                            className="flex min-w-0 flex-1 items-center gap-2 rounded-md p-1 hover:bg-accent/40"
                                        >
                                            <ItemImage
                                                src={piece.imageUrl}
                                                alt={piece.name}
                                                className="size-10"
                                            />
                                            <span className="min-w-0 flex-1">
                                                <span className="block truncate text-sm">
                                                    {piece.name}
                                                </span>
                                                <span className="block truncate text-xs text-muted-foreground">
                                                    {piece.type ?? piece.slot}
                                                </span>
                                            </span>
                                            <LevelBadge level={piece.level} />
                                        </Link>
                                        <AddToSetMenu
                                            kind="item"
                                            id={piece.id}
                                            mySets={mySets}
                                            label="Ajouter"
                                        />
                                    </li>
                                ))}
                            </ul>
                        </CardContent>
                    </Card>
                </div>

                <CompareTray />
            </div>
        </>
    );
}

CatalogGameSet.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Catalogue', href: index() },
        { title: props.gameSet.name, href: showGameSet(props.gameSet.id) },
    ],
});
