import LedgerStat from '@/components/molecules/ledger-stat';
import { formatKamas } from '@/domain/sets';
import type { ItemStock, PriceStats } from '@/domain/trading';

export default function PriceStatsCards({
    stats,
    stock,
}: {
    stats: PriceStats | null;
    stock: ItemStock;
}) {
    return (
        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            {stats ? (
                <>
                    <LedgerStat label="Prix minimum">
                        {formatKamas(stats.min)}
                    </LedgerStat>
                    <LedgerStat label="Prix moyen">
                        {formatKamas(stats.avg)}
                    </LedgerStat>
                    <LedgerStat label="Prix maximum">
                        {formatKamas(stats.max)}
                    </LedgerStat>
                    <LedgerStat
                        label="Dernier relevé"
                        hint={`${stats.count} relevé${stats.count > 1 ? 's' : ''}`}
                    >
                        {formatKamas(stats.last)}
                    </LedgerStat>
                    <LedgerStat
                        label="Volatilité"
                        hint="Écart-type rapporté à la moyenne"
                    >
                        {(stats.volatility * 100).toLocaleString('fr-FR', {
                            maximumFractionDigits: 1,
                        })}{' '}
                        %
                    </LedgerStat>
                </>
            ) : (
                <p className="text-sm text-muted-foreground sm:col-span-2 lg:col-span-4">
                    Pas encore de relevé : les statistiques apparaîtront dès le
                    premier prix saisi.
                </p>
            )}
            <LedgerStat
                label="En stock"
                hint={`Prix de revient moyen : ${formatKamas(stock.avgCost)}`}
                theoretical
            >
                {stock.quantity.toLocaleString('fr-FR')} unité
                {stock.quantity > 1 ? 's' : ''}
            </LedgerStat>
        </div>
    );
}
