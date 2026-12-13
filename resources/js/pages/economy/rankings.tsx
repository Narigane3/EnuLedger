import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import OrderRankingTable from '@/components/organisms/order-ranking-table';
import RankingFiltersBar from '@/components/organisms/ranking-filters';
import RecipeRankingTable from '@/components/organisms/recipe-ranking-table';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { describeThresholds } from '@/domain/profitability';
import type {
    ProfessionOption,
    RankedOrder,
    RankedRecipe,
    RankingFilters,
    RankingsThresholds,
    Reference,
} from '@/domain/economy';
import { overview, rankings } from '@/routes/economy';
import { index as tradingIndex } from '@/routes/trading';

type Props = {
    filters: RankingFilters;
    servers: Reference[];
    professions: ProfessionOption[];
    thresholds: RankingsThresholds;
    recipes: RankedRecipe[];
    incompleteCount: number;
    orders: RankedOrder[];
};

export default function EconomyRankings({
    filters,
    servers,
    professions,
    thresholds,
    recipes,
    incompleteCount,
    orders,
}: Props) {
    return (
        <>
            <Head title="Classements" />

            <div className="space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Classements de rentabilité"
                        description="Les recettes et les opérations de négoce les plus rentables, d'après vos prix relevés."
                    />
                    <Button variant="secondary" asChild>
                        <Link href={overview()}>Vue économique</Link>
                    </Button>
                </div>

                <RankingFiltersBar
                    filters={filters}
                    servers={servers}
                    professions={professions}
                />

                <p className="text-xs text-muted-foreground">
                    {describeThresholds(thresholds)} Indicatif : les chiffres
                    reposent sur des prix saisis.
                </p>

                {filters.kind === 'recipes' ? (
                    <>
                        {incompleteCount > 0 && (
                            <Alert data-test="incomplete-hint">
                                <AlertTitle>
                                    {incompleteCount.toLocaleString('fr-FR')}{' '}
                                    {incompleteCount === 1
                                        ? 'recette ignorée faute de prix'
                                        : 'recettes ignorées faute de prix'}
                                </AlertTitle>
                                <AlertDescription>
                                    Il manque le prix de vente de l&apos;objet
                                    ou celui d&apos;un ingrédient.{' '}
                                    <Link
                                        href={tradingIndex({
                                            query:
                                                filters.server === null
                                                    ? {}
                                                    : {
                                                          server: filters.server,
                                                      },
                                        })}
                                        className="underline"
                                    >
                                        Relevez des prix dans le négoce
                                    </Link>{' '}
                                    pour les voir apparaître ici.
                                </AlertDescription>
                            </Alert>
                        )}
                        <RecipeRankingTable
                            recipes={recipes}
                            serverId={filters.server}
                        />
                    </>
                ) : (
                    <OrderRankingTable
                        orders={orders}
                        serverId={filters.server}
                    />
                )}
            </div>
        </>
    );
}

EconomyRankings.layout = {
    breadcrumbs: [{ title: 'Classements', href: rankings() }],
};
