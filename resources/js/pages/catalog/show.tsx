import { Head } from '@inertiajs/react';
import ItemImage from '@/components/atoms/item-image';
import LevelBadge from '@/components/atoms/level-badge';
import Tag from '@/components/atoms/tag';
import Heading from '@/components/heading';
import AddToSetMenu from '@/components/organisms/add-to-set-menu';
import CompareToggle from '@/components/molecules/compare-toggle';
import CompareTray from '@/components/organisms/compare-tray';
import ItemEffectsList from '@/components/organisms/item-effects-list';
import RecipeList from '@/components/organisms/recipe-list';
import SetBonusesPanel from '@/components/organisms/set-bonuses-panel';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { weaponSummary } from '@/domain/catalog';
import type { CatalogItemDetail, MySet } from '@/domain/catalog';
import { index, show } from '@/routes/catalog';

export default function CatalogShow({
    item,
    mySets,
}: {
    item: CatalogItemDetail;
    mySets: MySet[];
}) {
    const weapon = item.weapon ? weaponSummary(item.weapon) : '';

    return (
        <>
            <Head title={item.name} />

            <div className="space-y-6 p-4">
                <div className="flex items-start gap-4">
                    <ItemImage
                        src={item.imageUrl}
                        alt={item.name}
                        className="size-28"
                    />
                    <div className="space-y-2">
                        <Heading
                            title={item.name}
                            description={item.description ?? undefined}
                        />
                        <div className="flex flex-wrap gap-2">
                            <LevelBadge level={item.level} />
                            {item.type && <Tag>{item.type}</Tag>}
                            {item.slot && <Tag>{item.slot}</Tag>}
                        </div>
                        <div className="flex flex-wrap items-center gap-3">
                            {item.category === 'equipment' && (
                                <>
                                    <AddToSetMenu
                                        kind="item"
                                        id={item.id}
                                        mySets={mySets}
                                        size="default"
                                    />
                                    <CompareToggle
                                        id={item.id}
                                        name={item.name}
                                    />
                                </>
                            )}
                        </div>
                    </div>
                </div>

                {item.conditionsText && (
                    <div
                        role="note"
                        className="rounded-md border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-950/40 dark:text-amber-200"
                    >
                        <p className="font-medium">
                            Conditions d&apos;équipement
                        </p>
                        <p>{item.conditionsText}</p>
                    </div>
                )}

                <div className="grid gap-4 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Caractéristiques</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {weapon !== '' && (
                                <p className="text-sm font-medium">{weapon}</p>
                            )}
                            <ItemEffectsList effects={item.effects} />
                            {item.pods !== null && (
                                <p className="text-xs text-muted-foreground">
                                    {item.pods} pods
                                </p>
                            )}
                        </CardContent>
                    </Card>

                    {item.recipe.length > 0 && (
                        <Card>
                            <CardHeader>
                                <CardTitle>Recette</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <RecipeList recipe={item.recipe} />
                            </CardContent>
                        </Card>
                    )}

                    {item.set && (
                        <Card className="lg:col-span-2">
                            <CardHeader>
                                <CardTitle>{item.set.name}</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <SetBonusesPanel
                                    set={item.set}
                                    mySets={mySets}
                                />
                            </CardContent>
                        </Card>
                    )}
                </div>

                <CompareTray />
            </div>
        </>
    );
}

CatalogShow.layout = (props: { item: CatalogItemDetail }) => ({
    breadcrumbs: [
        { title: 'Catalogue', href: index() },
        { title: props.item.name, href: show(props.item.id) },
    ],
});
