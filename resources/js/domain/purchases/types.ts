export type PurchaseLine = {
    setItemId: number;
    name: string | null;
    setId: number;
    setName: string;
    characterId: number;
    characterName: string;
    slotName: string;
    priority: number | null;
    estimatedPrice: number | null;
    /** Running total of the estimated prices in the suggested purchase order. */
    cumulativeCost: number;
    /** False when the budget is exhausted before this line (only meaningful with a budget). */
    affordable: boolean;
    /** No estimated price: counted as 0 in the totals. */
    unpriced: boolean;
};

/** Budget-dependent figures are null when no budget was given. */
export type PurchaseIndicators = {
    estimatedCost: number;
    unpricedCount: number;
    budget: number | null;
    remainingToFund: number | null;
    theoreticalInflow: number;
    remainingToFundAfterSales: number | null;
    budgetLeft: number | null;
};

export type WatchlistItem = {
    setItemId: number;
    name: string | null;
    setId: number;
    setName: string;
    characterName: string;
    salePrice: number | null;
    taxPaid: number;
    netResale: number | null;
    listedAt: string | null;
    daysListed: number | null;
};

export type TimelineMonth = {
    /** "2026-11" */
    month: string;
    spent: number;
    resold: number;
    net: number;
    cumulativeNet: number;
};

export type BreakdownEntry = { name: string; amount: number };

export type Timeline = {
    months: TimelineMonth[];
    bySlot: BreakdownEntry[];
    byCharacter: BreakdownEntry[];
};

export type PurchaseFilters = {
    character: number | null;
    set: number | null;
    sort: string | null;
    budget: number | null;
};

export type PurchaseOptions = {
    characters: { id: number; name: string }[];
    sets: { id: number; name: string; characterId: number }[];
};

export type PurchaseSortOption = { value: string; label: string };

export type PurchasePlan = {
    lines: PurchaseLine[];
    indicators: PurchaseIndicators;
};

export type Simulation = {
    count: number;
    cost: number;
    unpricedCount: number;
    /** budget - cost; null without a budget. */
    budgetLeft: number | null;
};

export type BarGeometry = {
    month: string;
    value: number;
    x: number;
    y: number;
    width: number;
    height: number;
};

export type ChartGeometry = {
    width: number;
    height: number;
    zeroY: number;
    bars: BarGeometry[];
    /** SVG polyline "x,y x,y" of the cumulative net line. */
    linePoints: string;
    max: number;
    min: number;
};
