import { Head, Link } from '@inertiajs/react';
import ItemImage from '@/components/atoms/item-image';
import Heading from '@/components/heading';
import PeriodSelector from '@/components/molecules/period-selector';
import ServerSwitcher from '@/components/molecules/server-switcher';
import ObservationsTable from '@/components/organisms/observations-table';
import OrdersTable from '@/components/organisms/orders-table';
import TradeHistoryTable from '@/components/organisms/trade-history-table';
import PriceChart from '@/components/organisms/price-chart';
import PriceObservationDialog from '@/components/organisms/price-observation-dialog';
import PriceStatsCards from '@/components/organisms/price-stats';
import { Button } from '@/components/ui/button';
import type {
    ClosedOrder,
    ItemStock,
    MarketOrder,
    PriceObservation,
    PriceStats,
    Reference,
    TradedItem,
} from '@/domain/trading';
import { index } from '@/routes/trading';
import { history } from '@/routes/trading/items';

type Props = {
    server: Reference | null;
    servers?: Reference[];
    item: TradedItem;
    days: number;
    observations: PriceObservation[];
    stats: PriceStats | null;
    orders: MarketOrder[];
    closedOrders: ClosedOrder[];
    stock: ItemStock;
    taxRate?: number;
};

export default function TradingHistory({
    server,
    servers = [],
    item,
    days,
    observations,
    stats,
    orders,
    closedOrders,
    stock,
    taxRate = 0,
}: Props) {
    const url = history({ itemKey: item.itemKey }).url;
    const query: Record<string, string | number> = server
        ? { server: server.id }
        : {};

    return (
        <>
            <Head title={`Prix : ${item.itemName}`} />

            <div className="space-y-8 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="flex items-center gap-3">
                        {item.imageUrl && (
                            <ItemImage
                                src={item.imageUrl}
                                alt=""
                                className="size-12"
                            />
                        )}
                        <Heading
                            title={item.itemName}
                            description={
                                server
                                    ? `Historique des prix sur ${server.name}`
                                    : 'Historique des prix'
                            }
                        />
                    </div>
                    <div className="flex flex-wrap items-end gap-3">
                        {servers.length > 0 && (
                            <ServerSwitcher
                                servers={servers}
                                current={server}
                                url={url}
                                query={{ days }}
                            />
                        )}
                        <PeriodSelector days={days} url={url} query={query} />
                        <PriceObservationDialog
                            serverId={server?.id ?? null}
                            item={item}
                            label="Relever un prix"
                            variant="default"
                        />
                        <Button variant="secondary" asChild>
                            <Link
                                href={
                                    server
                                        ? `${index().url}?server=${server.id}`
                                        : index().url
                                }
                            >
                                Retour au négoce
                            </Link>
                        </Button>
                    </div>
                </div>

                <PriceStatsCards stats={stats} stock={stock} />

                <section className="space-y-3">
                    <h2 className="text-base font-semibold">
                        Évolution du prix à l’unité
                    </h2>
                    <PriceChart observations={observations} />
                </section>

                <section className="space-y-3">
                    <h2 className="text-base font-semibold">Relevés</h2>
                    <ObservationsTable observations={observations} />
                </section>

                <section className="space-y-3">
                    <h2 className="text-base font-semibold">
                        Ordres en vente pour cet objet
                    </h2>
                    <OrdersTable
                        orders={orders}
                        taxRate={taxRate}
                        serverId={server?.id ?? null}
                        showActions={taxRate > 0}
                    />
                </section>

                <section className="space-y-3">
                    <h2 className="text-base font-semibold">
                        Ventes conclues et ordres retirés
                    </h2>
                    <TradeHistoryTable orders={closedOrders} />
                </section>
            </div>
        </>
    );
}

TradingHistory.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Négoce HDV', href: index() },
        {
            title: props.item.itemName,
            href: history({ itemKey: props.item.itemKey }),
        },
    ],
});
