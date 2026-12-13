import { useState } from 'react';
import LedgerStat from '@/components/molecules/ledger-stat';
import { Button } from '@/components/ui/button';
import { formatDateTime, startCatalogSync } from '@/domain/admin';
import type { CatalogStats } from '@/domain/admin';

export default function CatalogSyncPanel({ stats }: { stats: CatalogStats }) {
    const [pending, setPending] = useState<'normal' | 'force' | null>(null);

    const run = (force: boolean) => {
        setPending(force ? 'force' : 'normal');
        startCatalogSync(force, () => setPending(null));
    };

    return (
        <div className="space-y-4">
            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <LedgerStat label="Équipements">{stats.items}</LedgerStat>
                <LedgerStat label="Ressources">{stats.resources}</LedgerStat>
                <LedgerStat label="Panoplies">{stats.sets}</LedgerStat>
                <LedgerStat label="Effets">{stats.effects}</LedgerStat>
                <LedgerStat label="Version du jeu">
                    {stats.lastVersion ?? '—'}
                </LedgerStat>
                <LedgerStat label="Dernière synchronisation réussie">
                    {formatDateTime(stats.lastSuccessAt)}
                </LedgerStat>
            </div>

            <div className="flex flex-wrap items-center gap-3">
                <Button disabled={pending !== null} onClick={() => run(false)}>
                    Synchroniser maintenant
                </Button>
                <Button
                    variant="secondary"
                    disabled={pending !== null}
                    onClick={() => run(true)}
                >
                    Forcer la synchronisation
                </Button>
            </div>
            <p className="text-sm text-muted-foreground">
                La synchronisation s’exécute en arrière-plan : elle vérifie la
                version du jeu puis ne télécharge les données que si elle a
                changé (« forcer » les retélécharge dans tous les cas). Le
                résultat apparaît dans l’historique ci-dessous.
            </p>
        </div>
    );
}
