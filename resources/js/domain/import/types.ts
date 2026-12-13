import type { Character } from '@/domain/characters';
import type { ItemStatus } from '@/domain/sets';

/** A line of the spreadsheet as parsed by the server (characters/import-preview props). */
export type ImportLine = {
    key: string;
    sourceLabel: string;
    slotSlug: string | null;
    slotName: string | null;
    position: number;
    name: string | null;
    purchasePrice: number | null;
    salePrice: number | null;
    status: ItemStatus;
    catalogItemId: number | null;
    catalogMatch: string | null;
    warnings: string[];
};

export type ImportTotals = {
    invested: number;
    resale: number;
    netCost: number;
};

/** Totals written in the spreadsheet itself, when it has a "total" line. */
export type SheetTotals = {
    invested: number | null;
    resale: number | null;
    amortization: number | null;
};

export type ImportStatusOption = {
    value: ItemStatus;
    label: string;
};

export type ImportPreviewProps = {
    character: Character;
    setName: string;
    lines: ImportLine[];
    totals: ImportTotals;
    sheetTotals: SheetTotals | null;
    warnings: string[];
    statuses: ImportStatusOption[];
};

/** A line being edited in the preview: the server line plus the "linked to the catalogue" switch. */
export type ImportDraftLine = Omit<ImportLine, 'catalogItemId'> & {
    catalogItemId: number | null;
    /** Catalogue link kept (true) or dropped by the user (false). */
    linked: boolean;
    /** Original id proposed by the server, so the link can be restored. */
    proposedCatalogItemId: number | null;
};

/** Body expected by characters.import.store. */
export type ImportPayload = {
    set_name: string;
    lines: {
        slot_slug: string | null;
        source_label?: string;
        position: number;
        name: string | null;
        purchase_price: number | null;
        sale_price: number | null;
        status: ItemStatus;
        catalog_item_id: number | null;
    }[];
};

export type SheetComparisonRow = {
    label: string;
    sheet: number;
    computed: number;
    matches: boolean;
};
