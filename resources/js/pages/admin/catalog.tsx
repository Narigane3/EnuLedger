import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import ApiUsagePanel from '@/components/organisms/api-usage-panel';
import CatalogSyncPanel from '@/components/organisms/catalog-sync-panel';
import SyncHistoryTable from '@/components/organisms/sync-history-table';
import type { ApiUsage, CatalogStats, CatalogSyncRow } from '@/domain/admin';
import { index } from '@/routes/admin/catalog';

export default function AdminCatalog({
    syncs,
    stats,
    api,
}: {
    syncs: CatalogSyncRow[];
    stats: CatalogStats;
    api: ApiUsage;
}) {
    return (
        <>
            <Head title="Catalogue" />

            <div className="space-y-8 p-4">
                <Heading
                    title="Catalogue du jeu"
                    description="Copie locale des données du jeu, synchronisée avec l’API."
                />

                <CatalogSyncPanel stats={stats} />

                <section className="space-y-3">
                    <Heading
                        variant="small"
                        title="Utilisation de l’API"
                        description="Toutes les requêtes passent par un limiteur de débit partagé."
                    />
                    <ApiUsagePanel api={api} />
                </section>

                <section className="space-y-3">
                    <Heading
                        variant="small"
                        title="Historique des synchronisations"
                    />
                    <SyncHistoryTable syncs={syncs} />
                </section>
            </div>
        </>
    );
}

AdminCatalog.layout = {
    breadcrumbs: [{ title: 'Catalogue', href: index() }],
};
