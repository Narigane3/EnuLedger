import type { ImportDraftLine, ImportLine, ImportPayload } from './types';

export function toDraft(lines: ImportLine[]): ImportDraftLine[] {
    return lines.map((line) => ({
        ...line,
        linked: line.catalogItemId !== null,
        proposedCatalogItemId: line.catalogItemId,
    }));
}

export function updateLine(
    lines: ImportDraftLine[],
    key: string,
    changes: Partial<ImportDraftLine>,
): ImportDraftLine[] {
    return lines.map((line) =>
        line.key === key ? { ...line, ...changes } : line,
    );
}

export function removeLine(
    lines: ImportDraftLine[],
    key: string,
): ImportDraftLine[] {
    return lines.filter((line) => line.key !== key);
}

/** Drops or restores the catalogue link proposed by the server. */
export function toggleCatalogLink(
    lines: ImportDraftLine[],
    key: string,
): ImportDraftLine[] {
    return lines.map((line) => {
        if (line.key !== key || line.proposedCatalogItemId === null) {
            return line;
        }

        const linked = !line.linked;

        return {
            ...line,
            linked,
            catalogItemId: linked ? line.proposedCatalogItemId : null,
        };
    });
}

export function toPayload(
    setName: string,
    lines: ImportDraftLine[],
): ImportPayload {
    return {
        set_name: setName.trim(),
        lines: lines.map((line) => ({
            slot_slug: line.slotSlug,
            source_label: line.sourceLabel,
            position: line.position,
            name:
                line.name && line.name.trim() !== '' ? line.name.trim() : null,
            purchase_price: line.purchasePrice,
            sale_price: line.salePrice,
            status: line.status,
            catalog_item_id: line.linked ? line.catalogItemId : null,
        })),
    };
}

/** A line the server cannot place: no slot recognised. It will be refused unless the user removes it. */
export function hasUnknownSlot(line: ImportDraftLine): boolean {
    return line.slotSlug === null;
}

export function countUnknownSlots(lines: ImportDraftLine[]): number {
    return lines.filter(hasUnknownSlot).length;
}
