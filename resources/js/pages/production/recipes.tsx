import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import PaginationBar from '@/components/molecules/pagination-bar';
import RecipeCard from '@/components/molecules/recipe-card';
import RecipeFilters from '@/components/organisms/recipe-filters';
import { useRecipeSearch } from '@/domain/production';
import type {
    Profession,
    RecipeFilters as RecipeFiltersType,
    RecipePage,
    Reference,
} from '@/domain/production';
import { index } from '@/routes/production';
import { index as recipesIndex } from '@/routes/production/recipes';

type Props = {
    filters: RecipeFiltersType;
    items: RecipePage;
    professions: Profession[];
    servers: Reference[];
};

export default function ProductionRecipes({
    filters,
    items,
    professions,
    servers,
}: Props) {
    const { state, update, goToPage } = useRecipeSearch(filters);

    return (
        <>
            <Head title="Recettes" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Recettes"
                    description="Choisissez un objet à fabriquer pour créer un plan de production."
                />

                <RecipeFilters
                    state={state}
                    professions={professions}
                    onChange={update}
                />

                <p className="text-sm text-muted-foreground">
                    {items.total.toLocaleString('fr-FR')} recette
                    {items.total > 1 ? 's' : ''}
                </p>

                {items.data.length === 0 ? (
                    <p className="rounded-xl border border-dashed p-6 text-sm text-muted-foreground">
                        Aucune recette ne correspond à ces filtres.
                    </p>
                ) : (
                    <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                        {items.data.map((item) => (
                            <RecipeCard
                                key={item.id}
                                item={item}
                                servers={servers}
                            />
                        ))}
                    </div>
                )}

                <PaginationBar
                    page={items.current_page}
                    lastPage={items.last_page}
                    onPage={goToPage}
                />
            </div>
        </>
    );
}

ProductionRecipes.layout = {
    breadcrumbs: [
        { title: 'Production', href: index() },
        { title: 'Recettes', href: recipesIndex() },
    ],
};
