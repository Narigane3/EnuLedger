import { Link } from '@inertiajs/react';
import ItemImage from '@/components/atoms/item-image';
import KamasText from '@/components/atoms/kamas-text';
import MarginAmount from '@/components/atoms/margin-amount';
import VerdictLight from '@/components/atoms/verdict-light';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { ITEM_PLACEHOLDER_URL } from '@/domain/catalog';
import { describePriceAge } from '@/domain/economy';
import type { RankedRecipe } from '@/domain/economy';
import { describeMargin } from '@/domain/trading';
import { compare } from '@/routes/production';

export default function RecipeRankingTable({
    recipes,
    serverId,
}: {
    recipes: RankedRecipe[];
    serverId: number | null;
}) {
    if (recipes.length === 0) {
        return (
            <p className="rounded-xl border border-dashed p-6 text-sm text-muted-foreground">
                Aucune recette classable : il faut un prix de vente relevé pour
                l&apos;objet fabriqué et un prix pour chacun de ses ingrédients.
            </p>
        );
    }

    return (
        <div className="overflow-x-auto rounded-xl border">
            <table className="w-full min-w-[56rem] text-sm">
                <thead className="bg-muted/50 text-left text-xs text-muted-foreground">
                    <tr>
                        <th className="p-2">#</th>
                        <th className="p-2">Recette</th>
                        <th className="p-2">Métier</th>
                        <th className="p-2 text-right">Coût</th>
                        <th className="p-2 text-right">Prix de vente</th>
                        <th className="p-2 text-right">Marge / unité</th>
                        <th className="p-2 text-right">Marge %</th>
                        <th className="p-2">Rentabilité</th>
                        <th className="p-2">Prix relevé</th>
                        <th className="p-2" />
                    </tr>
                </thead>
                <tbody>
                    {recipes.map((recipe, index) => (
                        <tr
                            key={recipe.catalogItemId}
                            className="border-t align-middle"
                            data-test="ranked-recipe"
                        >
                            <td className="p-2 text-muted-foreground tabular-nums">
                                {index + 1}
                            </td>
                            <td className="p-2">
                                <div className="flex items-center gap-2">
                                    <ItemImage
                                        src={
                                            recipe.imageUrl ??
                                            ITEM_PLACEHOLDER_URL
                                        }
                                        alt=""
                                        className="size-8"
                                    />
                                    <span className="font-medium">
                                        {recipe.name}
                                    </span>
                                </div>
                            </td>
                            <td className="p-2 text-muted-foreground">
                                {recipe.profession ?? '—'}
                            </td>
                            <td className="p-2 text-right">
                                <KamasText value={recipe.unitCost} />
                            </td>
                            <td className="p-2 text-right">
                                <KamasText value={recipe.expectedUnitPrice} />
                            </td>
                            <td className="p-2 text-right">
                                <MarginAmount value={recipe.marginPerUnit} />
                            </td>
                            <td className="p-2 text-right tabular-nums">
                                {describeMargin(recipe.marginPercent)}
                            </td>
                            <td className="p-2">
                                <VerdictLight verdict={recipe.verdict} />
                            </td>
                            <td className="p-2 text-muted-foreground">
                                {describePriceAge(recipe.priceAgeDays)}
                                {recipe.stale && (
                                    <Badge
                                        variant="outline"
                                        className="ml-2 border-amber-500 text-amber-700 dark:text-amber-400"
                                    >
                                        Prix ancien
                                    </Badge>
                                )}
                            </td>
                            <td className="p-2 text-right">
                                <Button variant="secondary" size="sm" asChild>
                                    <Link
                                        href={compare(recipe.catalogItemId, {
                                            query:
                                                serverId === null
                                                    ? {}
                                                    : { server: serverId },
                                        })}
                                    >
                                        Fabriquer ?
                                    </Link>
                                </Button>
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
