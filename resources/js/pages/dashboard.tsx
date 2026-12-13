import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import CharacterLedgerTable from '@/components/organisms/character-ledger-table';
import LedgerSummary from '@/components/organisms/ledger-summary';
import type { CharacterLedgerRow, Ledger } from '@/domain/ledger';
import { dashboard } from '@/routes';

export default function Dashboard({
    total,
    characters,
}: {
    total: Ledger;
    characters: CharacterLedgerRow[];
}) {
    return (
        <>
            <Head title="Tableau de bord" />

            <div className="space-y-8 p-4">
                <section className="space-y-4">
                    <Heading
                        title="Bilan du compte"
                        description="Tous personnages confondus. Les montants « théoriques » ne sont pas encore réalisés."
                    />
                    <LedgerSummary ledger={total} />
                </section>

                <section className="space-y-4">
                    <h2 className="text-sm font-medium text-muted-foreground">
                        Par personnage
                    </h2>
                    <CharacterLedgerTable characters={characters} />
                </section>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Tableau de bord',
            href: dashboard(),
        },
    ],
};
