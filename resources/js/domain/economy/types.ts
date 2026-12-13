import type { Thresholds, Verdict } from '@/domain/profitability';

export type Reference = { id: number; name: string };

export type OverviewFilters = { server: number | null; months: number };

export type OverviewMonth = {
    month: string;
    stuffSpent: number;
    stuffResold: number;
    stuffNet: number;
    tradingNet: number;
    tradingTaxes: number;
    productionCost: number;
    total: number;
};

export type OverviewTotals = {
    stuffNet: number;
    tradingNet: number;
    productionCost: number;
    total: number;
};

export type CharacterStuff = { id: number; name: string; stuffNet: number };

export type RankingKind = 'recipes' | 'orders';

export type RankingFilters = {
    kind: RankingKind;
    server: number | null;
    profession: string | null;
    days: number;
    page: number;
};

export type ProfessionOption = { key: string; name: string };

export type RankedRecipe = {
    catalogItemId: number;
    name: string;
    imageUrl: string | null;
    profession: string | null;
    unitCost: number;
    expectedUnitPrice: number;
    marginPerUnit: number;
    marginPercent: number | null;
    verdict: Verdict;
    priceAgeDays: number | null;
    stale: boolean;
};

export type RankedOrder = {
    itemKey: string;
    itemName: string;
    catalogItemId: number | null;
    imageUrl: string | null;
    ordersCount: number;
    units: number;
    net: number;
    marginPercent: number | null;
    avgDaysToSell: number | null;
    verdict: Verdict;
};

export type RankingsThresholds = Thresholds;

export type EconomyBarGeometry = {
    month: string;
    stuff: {
        x: number;
        y: number;
        width: number;
        height: number;
        value: number;
    };
    trading: {
        x: number;
        y: number;
        width: number;
        height: number;
        value: number;
    };
};

export type EconomyChartGeometry = {
    width: number;
    height: number;
    zeroY: number;
    bars: EconomyBarGeometry[];
    linePoints: string;
    cumulative: number[];
};
