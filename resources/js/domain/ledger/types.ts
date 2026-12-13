/** Totals computed by the backend (App\Domain\Economy\LedgerTotals). Integer kamas. */
export type Ledger = {
    invested: number;
    /** Real money back from sold items (sale price minus taxes). */
    realizedResale: number;
    /** Listing prices of items currently for sale: NOT realized. */
    theoreticalValue: number;
    taxesPaid: number;
    /** Positive = money lost so far, negative = net gain. */
    netCost: number;
    /** netCost if every item for sale sold at its listing price. */
    projectedNetCost: number;
    soldCount: number;
    forSaleCount: number;
};

export type SetLedger = Ledger & { setId: number };

export type CharacterLedgerRow = {
    id: number;
    name: string;
    breedClass: string;
    server: string;
    ledger: Ledger;
};

export type NetTone = 'cost' | 'gain' | 'neutral';
