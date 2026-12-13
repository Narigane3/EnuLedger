import type { Verdict } from '@/domain/profitability';

export type Reference = { id: number; name: string };

export type PurchaseSource = 'hdv' | 'craft' | 'harvest' | 'other';

export type StockLine = {
    itemKey: string;
    itemName: string;
    catalogItemId: number | null;
    imageUrl: string | null;
    quantity: number;
    avgCost: number;
    value: number;
    lastUnitPrice: number | null;
};

export type MarketOrder = {
    id: number;
    itemKey: string;
    itemName: string;
    catalogItemId: number | null;
    imageUrl: string | null;
    lots: number;
    lotSize: number;
    units: number;
    lotPrice: number;
    unitCost: number;
    taxPaid: number;
    theoreticalRevenue: number;
    theoreticalNet: number;
    listedAt: string;
    daysListed: number | null;
    /** Traffic light of the (theoretical) margin of this order. */
    verdict?: Verdict;
};

export type ClosedOrderStatus = 'sold' | 'withdrawn';

export type ClosedOrder = {
    id: number;
    itemName: string;
    status: ClosedOrderStatus;
    lots: number;
    lotSize: number;
    lotPrice: number;
    unitCost: number;
    taxPaid: number;
    revenue: number | null;
    net: number | null;
    marginPercent: number | null;
    resolvedAt: string;
    daysToSell: number | null;
    verdict?: Verdict;
};

export type TradingSummary = {
    realizedNet: number;
    taxesPaid: number;
    stockValue: number;
    theoreticalNet: number;
    soldCount: number;
};

export type TradingCharacter = { id: number; name: string; serverId: number };

export type TradedItem = {
    itemKey: string;
    itemName: string;
    catalogItemId: number | null;
    imageUrl: string | null;
};

export type ItemSearchResult = {
    key: string;
    name: string;
    catalogItemId: number | null;
    category: string;
    level: number | null;
    imageUrl: string | null;
};

/** What the user picked in the item field: a catalogue item, or free text. */
export type PickedItem = { catalogItemId: number | null; name: string };

export type PriceObservation = {
    id: number;
    observedAt: string;
    lotSize: number;
    lotPrice: number;
    unitPrice: number;
    source: string;
};

export type PriceStats = {
    min: number;
    avg: number;
    max: number;
    last: number;
    /** Ratio (0.16 = 16 %): standard deviation over the mean. */
    volatility: number;
    count: number;
};

export type ItemStock = { quantity: number; avgCost: number };

export type PriceChartGeometry = {
    width: number;
    height: number;
    points: { x: number; y: number; value: number; observedAt: string }[];
    polyline: string;
    min: number;
    max: number;
};
