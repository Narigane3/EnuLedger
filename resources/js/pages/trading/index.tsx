import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import ServerSwitcher from '@/components/molecules/server-switcher';
import OrdersTable from '@/components/organisms/orders-table';
import PriceObservationDialog from '@/components/organisms/price-observation-dialog';
import PurchaseDialog from '@/components/organisms/purchase-dialog';
import StockTable from '@/components/organisms/stock-table';
import TradeHistoryTable from '@/components/organisms/trade-history-table';
import TradingSummaryCards from '@/components/organisms/trading-summary';
import type {
    ClosedOrder,
    MarketOrder,
    Reference,
    StockLine,
    TradingCharacter,
    TradingSummary,
} from '@/domain/trading';
import { index } from '@/routes/trading';

type Props = {
    server: Reference | null;
    servers: Reference[];
    stock: StockLine[];
    orders: MarketOrder[];
    history: ClosedOrder[];
    summary: TradingSummary;
    characters: TradingCharacter[];
    taxRate: number;
};

export default function TradingIndex({
    server,
    servers,
    stock,
    orders,
    history,
    summary,
    characters,
    taxRate,
}: Props) {
    const serverCharacters = characters.filter(
        (character) => server !== null && character.serverId === server.id,
    );

    return (
        <>
            <Head title="Négoce HDV" />

            <div className="space-y-8 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Négoce HDV"
                        description="Achats, mises en vente et stock par serveur. Les prix sont ceux que vous saisissez."
                    />
                    <div className="flex flex-wrap items-center gap-2">
                        <ServerSwitcher
                            servers={servers}
                            current={server}
                            url={index().url}
                        />
                        <PriceObservationDialog serverId={server?.id ?? null} />
                        <PurchaseDialog
                            serverId={server?.id ?? null}
                            characters={serverCharacters}
                        />
                    </div>
                </div>

                {server === null ? (
                    <p className="rounded-xl border border-dashed p-6 text-sm text-muted-foreground">
                        Choisissez un serveur pour suivre vos achats et
                        reventes.
                    </p>
                ) : (
                    <>
                        <TradingSummaryCards summary={summary} />

                        <section className="space-y-3">
                            <h2 className="text-base font-semibold">Stock</h2>
                            <StockTable
                                stock={stock}
                                serverId={server.id}
                                taxRate={taxRate}
                                characters={serverCharacters}
                            />
                        </section>

                        <section className="space-y-3">
                            <h2 className="text-base font-semibold">
                                Ordres en vente{' '}
                                <span className="text-xs font-normal text-muted-foreground">
                                    (théorique tant que non conclu)
                                </span>
                            </h2>
                            <OrdersTable
                                orders={orders}
                                taxRate={taxRate}
                                serverId={server.id}
                            />
                        </section>

                        <section className="space-y-3">
                            <h2 className="text-base font-semibold">
                                Historique récent
                            </h2>
                            <TradeHistoryTable orders={history} />
                        </section>
                    </>
                )}
            </div>
        </>
    );
}

TradingIndex.layout = {
    breadcrumbs: [{ title: 'Négoce HDV', href: index() }],
};
