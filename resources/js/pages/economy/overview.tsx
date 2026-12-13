import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import CharacterStuffTable from '@/components/organisms/character-stuff-table';
import EconomyChart from '@/components/organisms/economy-chart';
import EconomyFilters from '@/components/organisms/economy-filters';
import EconomyMonthsTable from '@/components/organisms/economy-months-table';
import EconomyTotals from '@/components/organisms/economy-totals';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import type {
    CharacterStuff,
    OverviewFilters,
    OverviewMonth,
    OverviewTotals,
    Reference,
} from '@/domain/economy';
import { overview, rankings } from '@/routes/economy';

type Props = {
    filters: OverviewFilters;
    servers: Reference[];
    months: OverviewMonth[];
    totals: OverviewTotals;
    byCharacter: CharacterStuff[];
    taxRate: number;
};

export default function EconomyOverview({
    filters,
    servers,
    months,
    totals,
    byCharacter,
    taxRate,
}: Props) {
    return (
        <>
            <Head title="Économie" />

            <div className="space-y-8 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Vue économique"
                        description="Ce que votre stuff vous coûte et ce que le négoce vous rapporte, mois par mois."
                    />
                    <Button variant="secondary" asChild>
                        <Link href={rankings()}>Voir les classements</Link>
                    </Button>
                </div>

                <EconomyFilters filters={filters} servers={servers} />

                <EconomyTotals totals={totals} />

                <Alert>
                    <AlertTitle>Pas de double comptage</AlertTitle>
                    <AlertDescription>
                        Le coût de production est déjà intégré au prix de
                        revient du stock : il n&apos;est donc jamais ajouté au
                        résultat global. Il ne se réalise qu&apos;à la vente,
                        dans le négoce. Les chiffres reposent sur les prix que
                        vous avez saisis (taxe HDV actuelle :{' '}
                        {taxRate.toLocaleString('fr-FR', {
                            maximumFractionDigits: 2,
                        })}{' '}
                        %).
                    </AlertDescription>
                </Alert>

                <section className="space-y-3">
                    <h2 className="text-base font-semibold">
                        Résultat par mois
                    </h2>
                    <EconomyChart months={months} />
                    <EconomyMonthsTable months={months} />
                </section>

                <section className="space-y-3">
                    <h2 className="text-base font-semibold">
                        Stuff par personnage
                    </h2>
                    <CharacterStuffTable characters={byCharacter} />
                </section>
            </div>
        </>
    );
}

EconomyOverview.layout = {
    breadcrumbs: [{ title: 'Économie', href: overview() }],
};
