import type {
    ImportDraftLine,
    ImportTotals,
    SheetComparisonRow,
    SheetTotals,
} from './types';

/**
 * Local estimate shown while editing (labelled "estimation avant import"): invested = purchase prices of
 * every line that is not "to buy", resale = sale prices of sold lines. The real totals come from the
 * server ledger once the set is imported.
 */
export function estimateTotals(lines: ImportDraftLine[]): ImportTotals {
    let invested = 0;
    let resale = 0;

    for (const line of lines) {
        if (line.status !== 'to_buy') {
            invested += line.purchasePrice ?? 0;
        }

        if (line.status === 'sold') {
            resale += line.salePrice ?? 0;
        }
    }

    return { invested, resale, netCost: invested - resale };
}

/**
 * Compares the estimate with the totals written in the sheet. The sheet shows the amortization as a
 * negative number (resale - invested), so the net cost is compared in absolute value.
 */
export function compareWithSheet(
    estimate: ImportTotals,
    sheet: SheetTotals | null,
): SheetComparisonRow[] {
    if (sheet === null) {
        return [];
    }

    const rows: SheetComparisonRow[] = [];

    if (sheet.invested !== null) {
        rows.push(row('Total investi', sheet.invested, estimate.invested));
    }

    if (sheet.resale !== null) {
        rows.push(row('Total revente', sheet.resale, estimate.resale));
    }

    if (sheet.amortization !== null) {
        rows.push(
            row(
                'Coût net (amortissement)',
                Math.abs(sheet.amortization),
                Math.abs(estimate.netCost),
            ),
        );
    }

    return rows;
}

function row(
    label: string,
    sheet: number,
    computed: number,
): SheetComparisonRow {
    return { label, sheet, computed, matches: sheet === computed };
}

export function allMatch(rows: SheetComparisonRow[]): boolean {
    return rows.length > 0 && rows.every((r) => r.matches);
}
