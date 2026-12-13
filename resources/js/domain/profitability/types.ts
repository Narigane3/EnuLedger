export type Verdict = 'profitable' | 'borderline' | 'loss' | 'unknown';

/** Margin thresholds (in %) of the traffic light, set by the user. */
export type Thresholds = { green: number; amber: number };

export type ExpectedPriceSource = 'manual' | 'observation';

/** Margin per unit when the sale price or the cost varies by 10 %. */
export type Sensitivity = {
    pricePlus10: number;
    priceMinus10: number;
    costPlus10: number;
    costMinus10: number;
};

/** Computed by the backend: the frontend only formats it. */
export type Profitability = {
    expectedUnitPrice: number;
    expectedPriceSource: ExpectedPriceSource | null;
    taxRate: number;
    taxPerUnit: number;
    netRevenuePerUnit: number;
    unitCost: number;
    marginPerUnit: number;
    marginTotal: number;
    marginPercent: number | null;
    marginPerHour: number | null;
    breakEvenPrice: number | null;
    verdict: Verdict;
    thresholds: Thresholds;
    sensitivity: Sensitivity;
    incomplete: boolean;
};

export type ProfitabilitySettings = {
    greenPercent: number;
    amberPercent: number;
    staleDays: number;
};

export type VerdictTone = 'good' | 'warn' | 'bad' | 'none';
