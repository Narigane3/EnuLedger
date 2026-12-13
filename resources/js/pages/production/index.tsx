import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import PlanList from '@/components/organisms/plan-list';
import { Button } from '@/components/ui/button';
import type { PlanSummary, Profession, Reference } from '@/domain/production';
import { index } from '@/routes/production';
import { index as recipesIndex } from '@/routes/production/recipes';

type Props = {
    plans: PlanSummary[];
    professions: Profession[];
    servers: Reference[];
};

export default function ProductionIndex({ plans, professions }: Props) {
    return (
        <>
            <Head title="Production" />

            <div className="space-y-8 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Production"
                        description="Coût de fabrication de vos objets, calculé à partir des prix que vous relevez."
                    />
                    <Button asChild>
                        <Link href={recipesIndex()}>
                            Parcourir les recettes
                        </Link>
                    </Button>
                </div>

                <section className="space-y-3">
                    <h2 className="text-base font-semibold">Mes plans</h2>
                    <PlanList plans={plans} />
                </section>

                {professions.length > 0 && (
                    <section className="space-y-3">
                        <h2 className="text-base font-semibold">Métiers</h2>
                        <div className="flex flex-wrap gap-2">
                            {professions.map((profession) => (
                                <Button
                                    key={profession.key}
                                    variant="outline"
                                    size="sm"
                                    asChild
                                >
                                    <Link
                                        href={recipesIndex({
                                            query: {
                                                profession: profession.key,
                                            },
                                        })}
                                    >
                                        {profession.name} (
                                        {profession.recipesCount})
                                    </Link>
                                </Button>
                            ))}
                        </div>
                    </section>
                )}
            </div>
        </>
    );
}

ProductionIndex.layout = {
    breadcrumbs: [{ title: 'Production', href: index() }],
};
